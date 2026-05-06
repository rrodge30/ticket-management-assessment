<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\IssueCategory;
use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:200'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'priority' => ['required', new Enum(IssuePriority::class)],
            'category' => ['required', new Enum(IssueCategory::class)],
            'status' => ['sometimes', Rule::in([IssueStatus::Open->value, IssueStatus::InProgress->value])],
            'assignee' => ['nullable', 'string', 'max:120'],
            'reporter' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'A title is required.',
            'description.required' => 'A description is required.',
            'description.min' => 'Description must be at least :min characters.',
            'priority.Illuminate\Validation\Rules\Enum' => 'Priority must be one of: '.implode(', ', IssuePriority::values()),
            'category.Illuminate\Validation\Rules\Enum' => 'Category must be one of: '.implode(', ', IssueCategory::values()),
        ];
    }

    public function validated($key = null, $default = null): array
    {
        $data = parent::validated($key, $default);

        if (! isset($data['status'])) {
            $data['status'] = IssueStatus::Open->value;
        }

        return $data;
    }
}
