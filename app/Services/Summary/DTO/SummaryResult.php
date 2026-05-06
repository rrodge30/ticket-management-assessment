<?php

declare(strict_types=1);

namespace App\Services\Summary\DTO;

final class SummaryResult
{
    public function __construct(
        public readonly string $summary,
        public readonly string $suggestedAction,
        public readonly string $provider,
    ) {
    }

    public function toArray(): array
    {
        return [
            'summary' => $this->summary,
            'suggested_action' => $this->suggestedAction,
            'summary_provider' => $this->provider,
        ];
    }
}
