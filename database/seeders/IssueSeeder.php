<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\IssueCategory;
use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use App\Models\Issue;
use App\Services\Summary\IssueSummaryService;
use Illuminate\Database\Seeder;

class IssueSeeder extends Seeder
{
    public function run(IssueSummaryService $summaries): void
    {
        $samples = $this->samples();

        foreach ($samples as $row) {
            $overdue = $row['_overdue'] ?? null;
            unset($row['_overdue']);

            $issue = Issue::query()->create($row);
            $result = $summaries->summarize($issue);

            $issue->forceFill([
                'summary' => $result->summary,
                'suggested_action' => $result->suggestedAction,
                'summary_provider' => $result->provider,
                'summarized_at' => now(),
            ])->save();

            if ($overdue !== null) {
                $issue->forceFill([
                    'created_at' => now()->subHours((int) $overdue),
                ])->save();
            }
        }

        Issue::factory()->count(8)->create()->each(function (Issue $issue) use ($summaries): void {
            $result = $summaries->summarize($issue);
            $issue->forceFill([
                'summary' => $result->summary,
                'suggested_action' => $result->suggestedAction,
                'summary_provider' => $result->provider,
                'summarized_at' => now(),
            ])->save();
        });
    }

    private function samples(): array
    {
        return [
            [
                'title' => 'Checkout fails with 500 error on Visa cards',
                'description' => 'Customers report a 500 error when paying with Visa. Stripe webhook shows charge succeeded but our order is not created. Started after the 4.2 deploy. Mostly mobile Safari.',
                'priority' => IssuePriority::Critical->value,
                'category' => IssueCategory::Bug->value,
                'status' => IssueStatus::Open->value,
                'reporter' => 'Marlon Cruz',
                '_overdue' => 32,
            ],
            [
                'title' => 'Customer charged twice for same invoice',
                'description' => 'Account 88321 was charged twice for invoice INV-49210. Refund needs to be processed and we need to confirm the duplicate webhook root cause.',
                'priority' => IssuePriority::High->value,
                'category' => IssueCategory::Billing->value,
                'status' => IssueStatus::InProgress->value,
                'assignee' => 'Risa Domingo',
                'reporter' => 'support@acme.test',
                '_overdue' => 26,
            ],
            [
                'title' => 'Login throws timeout for users on long sessions',
                'description' => 'Users with sessions older than 12 hours hit a timeout when trying to refresh. The /auth/refresh endpoint takes 30s+ before failing.',
                'priority' => IssuePriority::High->value,
                'category' => IssueCategory::Performance->value,
                'status' => IssueStatus::Open->value,
                'reporter' => 'Anna Yu',
            ],
            [
                'title' => 'Dark mode toggle does not persist on mobile',
                'description' => 'Switching to dark mode on iOS reverts to light mode after closing the app. Localstorage seems fine in browser but app shell ignores it.',
                'priority' => IssuePriority::Low->value,
                'category' => IssueCategory::Bug->value,
                'status' => IssueStatus::Open->value,
                'reporter' => 'Diego Mendez',
            ],
            [
                'title' => 'Add CSV export to reporting page',
                'description' => 'Ops team wants to download a CSV of weekly metrics directly from the dashboard rather than asking engineering each week.',
                'priority' => IssuePriority::Medium->value,
                'category' => IssueCategory::Feature->value,
                'status' => IssueStatus::Open->value,
                'reporter' => 'Ops team',
            ],
            [
                'title' => 'Suspicious login attempts from foreign IPs',
                'description' => 'We are seeing a spike of login attempts from unfamiliar IP ranges against admin accounts. Need to verify and consider lockouts or geo-fencing.',
                'priority' => IssuePriority::Critical->value,
                'category' => IssueCategory::Security->value,
                'status' => IssueStatus::InProgress->value,
                'assignee' => 'Security on-call',
                'reporter' => 'Detective alert',
            ],
            [
                'title' => 'Account email change does not send confirmation',
                'description' => 'When a user updates their email, the confirmation link is never delivered. SES dashboard shows the message was sent but it never arrives.',
                'priority' => IssuePriority::Medium->value,
                'category' => IssueCategory::Account->value,
                'status' => IssueStatus::Open->value,
                'reporter' => 'Hana Pereira',
            ],
            [
                'title' => 'Slow dashboard load on Friday afternoons',
                'description' => 'Reports endpoint takes 10+ seconds Friday 4-6pm UTC. Likely correlated with the weekly aggregation job. Cache misses spike during this window.',
                'priority' => IssuePriority::Medium->value,
                'category' => IssueCategory::Performance->value,
                'status' => IssueStatus::Open->value,
                'reporter' => 'Tomasz Bauer',
            ],
            [
                'title' => 'Webhooks stop firing after token rotation',
                'description' => 'After rotating the API token, outgoing webhooks return 401 even with the new token. Customers had to re-paste the token to fix it.',
                'priority' => IssuePriority::High->value,
                'category' => IssueCategory::Bug->value,
                'status' => IssueStatus::Resolved->value,
                'assignee' => 'Risa Domingo',
                'reporter' => 'Acme Integration',
            ],
            [
                'title' => 'Invoice PDF missing tax line for EU customers',
                'description' => 'EU invoices are missing the VAT line on the generated PDF, even though the line is computed correctly in the API response.',
                'priority' => IssuePriority::High->value,
                'category' => IssueCategory::Billing->value,
                'status' => IssueStatus::InProgress->value,
                'assignee' => 'Pia Santos',
                'reporter' => 'Finance',
            ],
            [
                'title' => 'Support inbox shows duplicate threads',
                'description' => 'Same email thread appears twice on the support tool, which makes triage messy. Suspect a deduplication regression.',
                'priority' => IssuePriority::Low->value,
                'category' => IssueCategory::Bug->value,
                'status' => IssueStatus::Open->value,
                'reporter' => 'Support lead',
            ],
            [
                'title' => 'Old API v1 deprecation reminder',
                'description' => 'We need to send a reminder to customers still using API v1 endpoints two months before sunset and add a deprecation header in responses.',
                'priority' => IssuePriority::Low->value,
                'category' => IssueCategory::General->value,
                'status' => IssueStatus::Open->value,
                'reporter' => 'Platform PM',
            ],
            [
                'title' => 'Background job queue backlog exceeds 5000',
                'description' => 'Horizon shows the default queue backed up beyond 5k pending jobs every weeknight. Workers are healthy but throughput is not enough.',
                'priority' => IssuePriority::High->value,
                'category' => IssueCategory::Performance->value,
                'status' => IssueStatus::Open->value,
                'reporter' => 'Infra alert',
                '_overdue' => 40,
            ],
            [
                'title' => 'Account deletion does not remove uploaded files',
                'description' => 'Deleted accounts leave orphan files in S3. We need a cleanup job and a confirmation that GDPR deletion includes object storage.',
                'priority' => IssuePriority::Medium->value,
                'category' => IssueCategory::Security->value,
                'status' => IssueStatus::Open->value,
                'reporter' => 'Privacy officer',
            ],
            [
                'title' => 'Bulk import gives 422 on valid CSVs',
                'description' => 'Customers report 422 errors on the import endpoint even with files we generated as templates. Looks like a validation rule mismatch.',
                'priority' => IssuePriority::Medium->value,
                'category' => IssueCategory::Bug->value,
                'status' => IssueStatus::Reopened->value,
                'assignee' => 'Quincy Lin',
                'reporter' => 'Customer success',
            ],
            [
                'title' => 'Improve onboarding email sequence',
                'description' => 'Marketing wants to add three new onboarding emails over the first week and track open/click metrics inside the dashboard.',
                'priority' => IssuePriority::Low->value,
                'category' => IssueCategory::Feature->value,
                'status' => IssueStatus::Open->value,
                'reporter' => 'Marketing',
            ],
            [
                'title' => 'Reset password link expires too quickly',
                'description' => 'Customers say the reset password link expires within minutes. Logs show the cache TTL is at 5m, should likely be 60m.',
                'priority' => IssuePriority::Medium->value,
                'category' => IssueCategory::Account->value,
                'status' => IssueStatus::Open->value,
                'reporter' => 'Mei Chen',
            ],
            [
                'title' => 'Crash when uploading 0-byte image',
                'description' => 'Uploading an empty PNG crashes the image processor. Should reject with 422 instead and not flood the error tracker.',
                'priority' => IssuePriority::Low->value,
                'category' => IssueCategory::Bug->value,
                'status' => IssueStatus::Closed->value,
                'reporter' => 'QA',
            ],
            [
                'title' => 'Add SSO with Microsoft Entra',
                'description' => 'Enterprise customers are asking for SSO via Microsoft Entra. We already support Google. Need scope discovery and admin onboarding flow.',
                'priority' => IssuePriority::High->value,
                'category' => IssueCategory::Feature->value,
                'status' => IssueStatus::Open->value,
                'reporter' => 'Sales',
            ],
            [
                'title' => 'Audit log missing for billing exports',
                'description' => 'Exports from the billing page do not generate audit log entries. Compliance requires this for any data leaving the system.',
                'priority' => IssuePriority::Medium->value,
                'category' => IssueCategory::Security->value,
                'status' => IssueStatus::Open->value,
                'reporter' => 'Compliance',
            ],
            [
                'title' => 'Email notifications duplicated for shared inboxes',
                'description' => 'Shared inbox subscribers each get a notification per recipient instead of one. Likely a fan-out without dedupe.',
                'priority' => IssuePriority::Low->value,
                'category' => IssueCategory::General->value,
                'status' => IssueStatus::InProgress->value,
                'assignee' => 'Quincy Lin',
                'reporter' => 'Support',
            ],
        ];
    }
}
