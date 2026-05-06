<?php

declare(strict_types=1);

namespace App\Services\Summary\Providers;

use App\Exceptions\SummaryProviderException;
use App\Models\Issue;
use App\Services\Summary\Contracts\SummaryProviderInterface;
use App\Services\Summary\DTO\SummaryResult;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use Throwable;

class OpenAiSummaryProvider implements SummaryProviderInterface
{
    public function __construct(private readonly HttpFactory $http)
    {
    }

    public function name(): string
    {
        return 'openai';
    }

    public function generate(Issue $issue): SummaryResult
    {
        $apiKey = (string) config('services.openai.key');
        if ($apiKey === '') {
            throw new SummaryProviderException('OpenAI API key is not configured.');
        }

        $endpoint = (string) config('services.openai.endpoint');
        $model = (string) config('services.openai.model');
        $timeout = (int) config('services.openai.timeout');
        
        try {
            $response = $this->http
                ->withToken($apiKey)
                ->acceptJson()
                ->timeout($timeout)
                ->retry(2, 500, throw: false)
                ->post($endpoint, [
                    'model' => $model,
                    'temperature' => 0.2,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $this->systemPrompt()],
                        ['role' => 'user', 'content' => $this->userPrompt($issue)],
                    ],
                ])
                ->throw();
        } catch (RequestException|Throwable $e) {
            throw new SummaryProviderException('OpenAI request failed: '.$e->getMessage(), 0, $e);
        }

        $content = $response->json('choices.0.message.content');
        if (! is_string($content) || $content === '') {
            throw new SummaryProviderException('OpenAI returned an empty response.');
        }

        $payload = json_decode($content, true);
        if (! is_array($payload) || empty($payload['summary']) || empty($payload['suggested_action'])) {
            throw new SummaryProviderException('OpenAI returned malformed JSON.');
        }
        
        return new SummaryResult(
            summary: trim((string) $payload['summary']),
            suggestedAction: trim((string) $payload['suggested_action']),
            provider: $this->name(),
        );
    }

    private function systemPrompt(): string
    {
        return 'You triage support issues. Respond with strict JSON: '
            .'{"summary": "<<one sentence under 200 chars>>", "suggested_action": "<<one sentence next step>>"}. '
            .'No markdown, no extra fields.';
    }

    private function userPrompt(Issue $issue): string
    {
        $max = (int) config('issues.summary.max_description_chars');
        $description = mb_substr((string) $issue->description, 0, $max);

        return sprintf(
            "Title: %s\nCategory: %s\nPriority: %s\nDescription:\n%s",
            $issue->title,
            $issue->category->value,
            $issue->priority->value,
            $description,
        );
    }
}
