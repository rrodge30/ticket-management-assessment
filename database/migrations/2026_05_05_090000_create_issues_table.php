<?php

declare(strict_types=1);

use App\Enums\IssueCategory;
use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issues', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->text('description');
            $table->enum('priority', IssuePriority::values())->default(IssuePriority::Medium->value);
            $table->enum('category', IssueCategory::values())->default(IssueCategory::General->value);
            $table->enum('status', IssueStatus::values())->default(IssueStatus::Open->value);
            $table->string('assignee', 120)->nullable();
            $table->string('reporter', 120)->nullable();
            $table->text('summary')->nullable();
            $table->text('suggested_action')->nullable();
            $table->string('summary_provider', 40)->nullable();
            $table->timestamp('summarized_at')->nullable();
            $table->boolean('is_escalated')->default(false);
            $table->timestamp('escalated_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('priority');
            $table->index('category');
            $table->index('created_at');
            $table->index(['priority', 'status']);
            $table->index('is_escalated');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issues');
    }
};
