<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\EscalationService;
use Illuminate\Console\Command;

class EscalateOverdueIssues extends Command
{
    protected $signature = 'issues:escalate';

    protected $description = 'Flag high-priority issues that have breached the SLA threshold.';

    public function handle(EscalationService $service): int
    {
        $count = $service->escalateOverdue();
        $this->info(sprintf('Escalated %d issue(s).', $count));

        return self::SUCCESS;
    }
}
