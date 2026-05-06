<?php

declare(strict_types=1);

return [

    'sla_hours' => (int) env('ISSUE_SLA_HOURS', 24),

    'summary' => [
        'provider' => env('ISSUE_SUMMARY_PROVIDER', 'rule_based'),
        'cache_ttl' => (int) env('ISSUE_SUMMARY_CACHE_TTL', 86400),
        'cache_prefix' => 'issue_summary:',
        'max_description_chars' => 4000,
    ],

    'pagination' => [
        'default_per_page' => 15,
        'max_per_page' => 100,
    ],

    'idempotency' => [
        'header' => 'Idempotency-Key',
        'ttl' => 86400,
        'prefix' => 'idempotency:',
    ],

    'throttle' => [
        'read' => env('THROTTLE_API', '240,1'),
        'write' => env('THROTTLE_API_WRITE', '60,1'),
    ],

];
