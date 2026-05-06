<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\IssueRepositoryInterface;
use Psr\Log\LoggerInterface;

class EscalationService
{
    public function __construct(
        private readonly IssueRepositoryInterface $issues,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function escalateOverdue(): int
    {
        $slaHours = (int) config('issues.sla_hours');
        $candidates = $this->issues->dueForEscalation($slaHours);
        $count = 0;

        foreach ($candidates as $issue) {
            if (! $issue->shouldEscalate($slaHours)) {
                continue;
            }

            $issue->markEscalated();
            $count++;

            $this->logger->info('Issue escalated.', [
                'issue_id' => $issue->id,
                'priority' => $issue->priority->value,
                'age_hours' => $issue->created_at->diffInHours(now()),
            ]);
        }

        return $count;
    }
}
