<?php

declare(strict_types=1);

namespace App\Services\Summary\Providers;

use App\Exceptions\SummaryProviderException;
use App\Models\Issue;
use App\Services\Summary\Contracts\SummaryProviderInterface;
use App\Services\Summary\DTO\SummaryResult;
use Illuminate\Http\Client\Factory as HttpFactory;
use Throwable;

class HuggingFaceSummaryProvider implements SummaryProviderInterface
{
    public function __construct(private readonly HttpFactory $http)
    {
    }

    public function name(): string
    {
        return 'huggingface';
    }

    public function generate(Issue $issue): SummaryResult
    {
        $apiKey = (string) config('services.huggingface.key');
        if ($apiKey === '') {
            throw new SummaryProviderException('Hugging Face API key is not configured.');
        }

        $endpoint = (string) config('services.huggingface.endpoint');
        $model = (string) config('services.huggingface.model');
        $timeout = (int) config('services.huggingface.timeout');

        try {
            $response = $this->http
                ->withToken($apiKey)
                ->acceptJson()
                ->timeout($timeout)
                ->retry(2, 500, throw: false)
                ->post($endpoint, [
                    'model' => $model,
                    'temperature' => 0.2,
                    'max_tokens' => 400,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $this->systemPrompt()],
                        ['role' => 'user', 'content' => $this->userPrompt($issue)],
                    ],
                ]);
        } catch (Throwable $e) {
            throw new SummaryProviderException('Hugging Face request failed at transport level: '.$e->getMessage(), 0, $e);
        }

        if ($response->failed()) {
            throw new SummaryProviderException(sprintf(
                'Hugging Face returned HTTP %d for model "%s": %s',
                $response->status(),
                $model,
                $this->extractError($response->body()),
            ));
        }

        $content = $response->json('choices.0.message.content');
        if (! is_string($content) || $content === '') {
            throw new SummaryProviderException('Hugging Face returned an empty response.');
        }

        $payload = json_decode($this->stripFences($content), true);
        if (! is_array($payload) || empty($payload['summary']) || empty($payload['suggested_action'])) {
            throw new SummaryProviderException('Hugging Face returned malformed JSON.');
        }

        return new SummaryResult(
            summary: trim((string) $payload['summary']),
            suggestedAction: trim((string) $payload['suggested_action']),
            provider: $this->name(),
        );
    }

    private function systemPrompt(): string
    {
        return 'You triage support issues. Respond with strict JSON only: '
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

    private function stripFences(string $content): string
    {
        $trimmed = trim($content);
        if (str_starts_with($trimmed, '```')) {
            $trimmed = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $trimmed) ?? $trimmed;
        }

        return trim($trimmed);
    }

    private function extractError(string $body): string
    {
        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            $message = $decoded['error']['message']
                ?? $decoded['error']
                ?? $decoded['message']
                ?? null;

            if (is_string($message) && $message !== '') {
                return $message;
            }
        }

        return mb_substr($body, 0, 300);
    }
}
