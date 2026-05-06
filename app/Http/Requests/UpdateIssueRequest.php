<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\IssueCategory;
use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'min:3', 'max:200'],
            'description' => ['sometimes', 'string', 'min:10', 'max:5000'],
            'priority' => ['sometimes', new Enum(IssuePriority::class)],
            'category' => ['sometimes', new Enum(IssueCategory::class)],
            'status' => ['sometimes', new Enum(IssueStatus::class)],
            'assignee' => ['sometimes', 'nullable', 'string', 'max:120'],
            'reporter' => ['sometimes', 'nullable', 'string', 'max:120'],
        ];
    }
}
