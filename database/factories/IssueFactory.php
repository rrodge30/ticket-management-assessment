<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\IssueCategory;
use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use App\Models\Issue;
use Illuminate\Database\Eloquent\Factories\Factory;

class IssueFactory extends Factory
{
    protected $model = Issue::class;

    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence(6),
            'description' => $this->faker->paragraphs(2, true),
            'priority' => $this->faker->randomElement(IssuePriority::values()),
            'category' => $this->faker->randomElement(IssueCategory::values()),
            'status' => $this->faker->randomElement(IssueStatus::values()),
            'assignee' => $this->faker->optional(0.6)->name(),
            'reporter' => $this->faker->name(),
        ];
    }

    public function open(): static
    {
        return $this->state(fn () => ['status' => IssueStatus::Open->value]);
    }

    public function critical(): static
    {
        return $this->state(fn () => ['priority' => IssuePriority::Critical->value]);
    }

    public function overdue(int $hours = 30): static
    {
        return $this->state(fn () => [
            'created_at' => now()->subHours($hours),
            'updated_at' => now()->subHours($hours),
        ]);
    }
}
