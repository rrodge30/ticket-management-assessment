<?php

declare(strict_types=1);

namespace App\Services\Summary\Contracts;

use App\Models\Issue;
use App\Services\Summary\DTO\SummaryResult;

interface SummaryProviderInterface
{
    public function name(): string;

    public function generate(Issue $issue): SummaryResult;
}
