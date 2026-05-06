<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Issue;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Issue
 */
class IssueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'priority' => $this->priority->value,
            'category' => $this->category->value,
            'status' => $this->status->value,
            'assignee' => $this->assignee,
            'reporter' => $this->reporter,
            'summary' => $this->summary,
            'suggested_action' => $this->suggested_action,
            'summary_provider' => $this->summary_provider,
            'summarized_at' => $this->summarized_at?->toIso8601String(),
            'is_escalated' => $this->is_escalated,
            'escalated_at' => $this->escalated_at?->toIso8601String(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
