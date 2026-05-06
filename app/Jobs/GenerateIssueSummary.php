<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Issue;
use App\Services\Summary\IssueSummaryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateIssueSummary implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;
    public int $timeout = 30;

    public function __construct(public readonly int $issueId)
    {
    }

    public function uniqueId(): string
    {
        return (string) $this->issueId;
    }

    public function backoff(): array
    {
        return [10, 30, 90];
    }

    public function handle(IssueSummaryService $service): void
    {
        $issue = Issue::query()->find($this->issueId);
        if ($issue === null) {
            return;
        }

        $result = $service->summarize($issue);

        $issue->forceFill([
            'summary' => $result->summary,
            'suggested_action' => $result->suggestedAction,
            'summary_provider' => $result->provider,
            'summarized_at' => now(),
        ])->save();
    }
}
