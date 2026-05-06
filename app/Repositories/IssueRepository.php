<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\IssueCategory;
use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use App\Models\Issue;
use App\Repositories\Contracts\IssueRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class IssueRepository implements IssueRepositoryInterface
{
    private const ALLOWED_SORTS = ['created_at', 'updated_at', 'priority', 'status', 'title'];

    public function paginate(array $filters = [], int $perPage = 15, string $sort = '-created_at'): LengthAwarePaginator
    {
        return $this->applyFilters(Issue::query(), $filters)
            ->tap(fn (Builder $q) => $this->applySort($q, $sort))
            ->paginate($perPage)
            ->withQueryString();
    }

    public function find(int $id): ?Issue
    {
        return Issue::query()->find($id);
    }

    public function findOrFail(int $id): Issue
    {
        return Issue::query()->findOrFail($id);
    }

    public function create(array $attributes): Issue
    {
        return Issue::query()->create($attributes)->refresh();
    }

    public function update(Issue $issue, array $attributes): Issue
    {
        $issue->fill($attributes)->save();

        return $issue->refresh();
    }

    public function dueForEscalation(int $slaHours): Collection
    {
        return Issue::query()
            ->active()
            ->where('is_escalated', false)
            ->whereIn('priority', [IssuePriority::High->value, IssuePriority::Critical->value])
            ->where('created_at', '<=', now()->subHours($slaHours))
            ->get();
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        if (! empty($filters['status'])) {
            $query->status(IssueStatus::from($filters['status']));
        }

        if (! empty($filters['priority'])) {
            $query->priority(IssuePriority::from($filters['priority']));
        }

        if (! empty($filters['category'])) {
            $query->category(IssueCategory::from($filters['category']));
        }

        if (array_key_exists('escalated', $filters) && $filters['escalated'] !== null) {
            $query->where('is_escalated', filter_var($filters['escalated'], FILTER_VALIDATE_BOOLEAN));
        }

        if (! empty($filters['search'])) {
            $term = $filters['search'];
            $query->where(function (Builder $q) use ($term): void {
                $q->whereLike('title', $term)->orWhere(fn (Builder $sub) => $sub->whereLike('description', $term));
            });
        }

        return $query;
    }

    private function applySort(Builder $query, string $sort): void
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, self::ALLOWED_SORTS, true)) {
            $column = 'created_at';
            $direction = 'desc';
        }

        $query->orderBy($column, $direction);
    }
}
