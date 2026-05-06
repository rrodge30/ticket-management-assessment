<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Issue;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface IssueRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 15, string $sort = '-created_at'): LengthAwarePaginator;

    public function find(int $id): ?Issue;

    public function findOrFail(int $id): Issue;

    public function create(array $attributes): Issue;

    public function update(Issue $issue, array $attributes): Issue;

    public function dueForEscalation(int $slaHours): Collection;
}
