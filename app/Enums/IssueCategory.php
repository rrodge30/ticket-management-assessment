<?php

declare(strict_types=1);

namespace App\Enums;

enum IssueCategory: string
{
    case Bug = 'bug';
    case Feature = 'feature';
    case Billing = 'billing';
    case Account = 'account';
    case Performance = 'performance';
    case Security = 'security';
    case General = 'general';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
