<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\IssueCategory;
use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use App\Exceptions\SummaryProviderException;
use App\Models\Issue;
use App\Services\Summary\Contracts\SummaryProviderInterface;
use Illuminate\Console\Command;

class TestSummaryProvider extends Command
{
    protected $signature = 'issues:test-summary
        {--title= : Optional title override}
        {--description= : Optional description override}
        {--priority=critical : low|medium|high|critical}
        {--category=bug : bug|feature|billing|account|performance|security|general}';

    protected $description = 'Send a single test issue through the configured summary provider and print the response.';

    public function handle(SummaryProviderInterface $provider): int
    {
        $issue = new Issue();
        $issue->title = (string) ($this->option('title') ?: 'Checkout fails with 500 error on Visa cards');
        $issue->description = (string) ($this->option('description') ?: 'Customers report a 500 error when paying with Visa. Stripe webhook shows charge succeeded but our order is not created. Started after the 4.2 deploy. Mostly mobile Safari.');
        $issue->priority = IssuePriority::from((string) $this->option('priority'));
        $issue->category = IssueCategory::from((string) $this->option('category'));
        $issue->status = IssueStatus::Open;

        $providerName = $provider->name();
        $this->line(sprintf('Resolved provider:    %s (%s)', $providerName, get_class($provider)));
        $this->line('ISSUE_SUMMARY_PROVIDER: '.(config('issues.summary.provider') ?: '(unset)'));
        $this->line('Model:                '.(config('services.'.$providerName.'.model') ?: 'n/a'));
        $this->line('---');

        $start = microtime(true);

        try {
            $result = $provider->generate($issue);
        } catch (SummaryProviderException $e) {
            $this->error('Provider failed: '.$e->getMessage());
            if ($e->getPrevious()) {
                $this->line('Underlying:           '.$e->getPrevious()->getMessage());
            }

            return self::FAILURE;
        }

        $elapsed = (int) round((microtime(true) - $start) * 1000);

        $this->info(sprintf('Provider returned in %d ms', $elapsed));
        $this->line('Provider:             '.$result->provider);
        $this->line('Summary:              '.$result->summary);
        $this->line('Suggested action:     '.$result->suggestedAction);

        return self::SUCCESS;
    }
}
