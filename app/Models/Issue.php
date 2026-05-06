<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\IssueCategory;
use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use Database\Factories\IssueFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Issue extends BaseModel
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'priority',
        'category',
        'status',
        'assignee',
        'reporter',
        'summary',
        'suggested_action',
        'summary_provider',
        'summarized_at',
        'is_escalated',
        'escalated_at',
        'resolved_at',
    ];

    protected $casts = [
        'priority' => IssuePriority::class,
        'category' => IssueCategory::class,
        'status' => IssueStatus::class,
        'is_escalated' => 'boolean',
        'summarized_at' => 'datetime',
        'escalated_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    protected static function newFactory(): IssueFactory
    {
        return IssueFactory::new();
    }

    public function scopeStatus(Builder $query, IssueStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof IssueStatus ? $status->value : $status);
    }

    public function scopePriority(Builder $query, IssuePriority|string $priority): Builder
    {
        return $query->where('priority', $priority instanceof IssuePriority ? $priority->value : $priority);
    }

    public function scopeCategory(Builder $query, IssueCategory|string $category): Builder
    {
        return $query->where('category', $category instanceof IssueCategory ? $category->value : $category);
    }

    public function scopeEscalated(Builder $query): Builder
    {
        return $query->where('is_escalated', true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            IssueStatus::Open->value,
            IssueStatus::InProgress->value,
            IssueStatus::Reopened->value,
        ]);
    }

    public function isOverdue(int $slaHours): bool
    {
        if (! $this->status->isActive()) {
            return false;
        }

        return $this->created_at?->lt(now()->subHours($slaHours)) ?? false;
    }

    public function shouldEscalate(int $slaHours): bool
    {
        return ! $this->is_escalated
            && $this->priority->escalates()
            && $this->isOverdue($slaHours);
    }

    public function markEscalated(): void
    {
        $this->forceFill([
            'is_escalated' => true,
            'escalated_at' => now(),
        ])->save();
    }
}
