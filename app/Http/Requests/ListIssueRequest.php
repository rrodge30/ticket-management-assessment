<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\IssueCategory;
use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class ListIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxPerPage = (int) config('issues.pagination.max_per_page');

        return [
            'status' => ['sometimes', new Enum(IssueStatus::class)],
            'priority' => ['sometimes', new Enum(IssuePriority::class)],
            'category' => ['sometimes', new Enum(IssueCategory::class)],
            'escalated' => ['sometimes', 'boolean'],
            'search' => ['sometimes', 'string', 'max:120'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.$maxPerPage],
            'sort' => ['sometimes', 'string', Rule::in([
                'created_at', '-created_at',
                'updated_at', '-updated_at',
                'priority', '-priority',
                'status', '-status',
                'title', '-title',
            ])],
        ];
    }

    public function filters(): array
    {
        return $this->only(['status', 'priority', 'category', 'escalated', 'search']);
    }

    public function perPage(): int
    {
        return (int) $this->input('per_page', config('issues.pagination.default_per_page'));
    }

    public function sort(): string
    {
        return (string) $this->input('sort', '-created_at');
    }
}
