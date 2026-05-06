<?php

declare(strict_types=1);

namespace App\Services\Summary\Providers;

use App\Enums\IssueCategory;
use App\Enums\IssuePriority;
use App\Models\Issue;
use App\Services\Summary\Contracts\SummaryProviderInterface;
use App\Services\Summary\DTO\SummaryResult;
use Illuminate\Support\Str;

class RuleBasedSummaryProvider implements SummaryProviderInterface
{
    private const KEYWORD_HINTS = [
        ['login', 'Authentication or login flow appears affected.'],
        ['password', 'Likely tied to credentials or password recovery.'],
        ['payment', 'Touches the payment pipeline.'],
        ['invoice', 'Touches billing/invoice records.'],
        ['refund', 'Refund handling is involved.'],
        ['crash', 'Application crash reported.'],
        ['error 500', 'Server-side 500 reported.'],
        ['500', 'Server-side error code reported.'],
        ['404', 'Missing route or resource reported.'],
        ['slow', 'Performance degradation reported.'],
        ['timeout', 'Timeout indicates upstream or query latency.'],
        ['database', 'Database layer is implicated.'],
        ['email', 'Email delivery is implicated.'],
        ['mobile', 'Mobile platform behavior is involved.'],
        ['ios', 'iOS-specific behavior is involved.'],
        ['android', 'Android-specific behavior is involved.'],
        ['permission', 'Access or permissions are involved.'],
        ['data loss', 'Possible data loss — verify integrity.'],
    ];

    public function name(): string
    {
        return 'rule_based';
    }

    public function generate(Issue $issue): SummaryResult
    {
        $description = trim((string) $issue->description);
        $hints = $this->extractHints($description);

        return new SummaryResult(
            summary: $this->buildSummary($issue, $description, $hints),
            suggestedAction: $this->buildAction($issue, $hints),
            provider: $this->name(),
        );
    }

    private function extractHints(string $description): array
    {
        $haystack = Str::lower($description);
        $hints = [];

        foreach (self::KEYWORD_HINTS as [$needle, $hint]) {
            if (str_contains($haystack, $needle)) {
                $hints[] = $hint;
            }
        }

        return array_values(array_unique($hints));
    }

    private function buildSummary(Issue $issue, string $description, array $hints): string
    {
        $headline = Str::of($description)
            ->replaceMatches('/\s+/', ' ')
            ->limit(180, '...')
            ->toString();

        $context = sprintf(
            '[%s/%s] %s',
            Str::title(str_replace('_', ' ', $issue->category->value)),
            Str::title($issue->priority->value),
            $headline
        );

        if ($hints !== []) {
            $context .= ' Signals: '.implode(' ', array_slice($hints, 0, 2));
        }

        return $context;
    }

    private function buildAction(Issue $issue, array $hints): string
    {
        $base = match ($issue->category) {
            IssueCategory::Bug => 'Reproduce locally, capture stack trace, and assign to the owning engineer.',
            IssueCategory::Feature => 'Add to the product backlog and size during the next refinement.',
            IssueCategory::Billing => 'Pull the customer\'s last three invoices and confirm against payment provider logs.',
            IssueCategory::Account => 'Verify account state and audit recent logins before responding.',
            IssueCategory::Performance => 'Capture timings and run a profiler against the affected request path.',
            IssueCategory::Security => 'Triage as security-sensitive: notify on-call and isolate affected resources.',
            IssueCategory::General => 'Acknowledge receipt and route to the appropriate team based on description.',
        };

        $priorityOverride = match ($issue->priority) {
            IssuePriority::Critical => 'Treat as P1: page on-call immediately and open an incident channel.',
            IssuePriority::High => 'Respond within SLA and confirm scope before engineering pickup.',
            default => null,
        };

        $signal = $hints[0] ?? null;

        return collect([$priorityOverride, $base, $signal])
            ->filter()
            ->implode(' ');
    }
}
