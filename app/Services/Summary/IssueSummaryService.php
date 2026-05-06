<?php

declare(strict_types=1);

namespace App\Services\Summary;

use App\Exceptions\SummaryProviderException;
use App\Models\Issue;
use App\Services\Summary\Contracts\SummaryProviderInterface;
use App\Services\Summary\DTO\SummaryResult;
use App\Services\Summary\Providers\RuleBasedSummaryProvider;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Psr\Log\LoggerInterface;

class IssueSummaryService
{
    public function __construct(
        private readonly SummaryProviderInterface $primary,
        private readonly RuleBasedSummaryProvider $fallback,
        private readonly CacheRepository $cache,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function summarize(Issue $issue): SummaryResult
    {
        $cacheKey = $this->cacheKey($issue);
        $ttl = (int) config('issues.summary.cache_ttl');

        $cached = $this->cache->get($cacheKey);
        if (is_array($cached)) {
            return new SummaryResult(
                summary: (string) $cached['summary'],
                suggestedAction: (string) $cached['suggested_action'],
                provider: (string) $cached['summary_provider'],
            );
        }

        $result = $this->generate($issue);
        $this->cache->put($cacheKey, $result->toArray(), $ttl);

        return $result;
    }

    private function generate(Issue $issue): SummaryResult
    {
        if ($this->primary instanceof RuleBasedSummaryProvider) {
            return $this->primary->generate($issue);
        }

        try {
            return $this->primary->generate($issue);
        } catch (SummaryProviderException $e) {
            $this->logger->warning('Primary summary provider failed; using fallback.', [
                'provider' => $this->primary->name(),
                'issue_id' => $issue->id,
                'error' => $e->getMessage(),
            ]);

            return $this->fallback->generate($issue);
        }
    }

    private function cacheKey(Issue $issue): string
    {
        $hash = hash('sha256', sprintf(
            '%s|%s|%s|%s',
            $issue->title,
            $issue->description,
            $issue->category->value,
            $issue->priority->value,
        ));

        return config('issues.summary.cache_prefix').$hash;
    }
}
