<?php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\Contracts\IssueRepositoryInterface;
use App\Repositories\IssueRepository;
use App\Services\Summary\Contracts\SummaryProviderInterface;
use App\Services\Summary\Providers\HuggingFaceSummaryProvider;
use App\Services\Summary\Providers\OpenAiSummaryProvider;
use App\Services\Summary\Providers\RuleBasedSummaryProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public array $bindings = [
        IssueRepositoryInterface::class => IssueRepository::class,
    ];

    public function register(): void
    {
        $this->app->bind(SummaryProviderInterface::class, function (Application $app): SummaryProviderInterface {
            return match (config('issues.summary.provider')) {
                'openai' => $app->make(OpenAiSummaryProvider::class),
                'huggingface' => $app->make(HuggingFaceSummaryProvider::class),
                default => $app->make(RuleBasedSummaryProvider::class),
            };
        });
    }
}
