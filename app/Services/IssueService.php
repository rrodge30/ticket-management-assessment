<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\IssueStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Jobs\GenerateIssueSummary;
use App\Models\Issue;
use App\Repositories\Contracts\IssueRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class IssueService
{
    public function __construct(private readonly IssueRepositoryInterface $issues)
    {
    }

    public function list(array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        return $this->issues->paginate($filters, $perPage, $sort);
    }

    public function find(int $id): Issue
    {
        return $this->issues->findOrFail($id);
    }

    public function create(array $attributes): Issue
    {
        $issue = DB::transaction(fn () => $this->issues->create($attributes));

        GenerateIssueSummary::dispatch($issue->id);

        return $issue;
    }

    public function update(Issue $issue, array $attributes): Issue
    {
        $descriptionChanged = array_key_exists('description', $attributes)
            && $attributes['description'] !== $issue->description;

        if (array_key_exists('status', $attributes)) {
            $this->ensureValidTransition($issue, IssueStatus::from((string) $attributes['status']));

            if ($attributes['status'] === IssueStatus::Resolved->value && $issue->resolved_at === null) {
                $attributes['resolved_at'] = now();
            }
        }

        $updated = DB::transaction(fn () => $this->issues->update($issue, $attributes));

        if ($descriptionChanged) {
            $updated->forceFill(['summarized_at' => null])->save();
            GenerateIssueSummary::dispatch($updated->id);
        }

        return $updated;
    }

    private function ensureValidTransition(Issue $issue, IssueStatus $target): void
    {
        if ($issue->status === $target) {
            return;
        }

        if (! $issue->status->canTransitionTo($target)) {
            throw new InvalidStatusTransitionException($issue->status, $target);
        }
    }
}
