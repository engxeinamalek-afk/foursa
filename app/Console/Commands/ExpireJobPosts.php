<?php

namespace App\Console\Commands;

use App\Services\JobPostService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('jobs:expire
    {--dry-run : Run the command without saving changes to the database} 
    {--days=0 : Grace period in days after expiration date}')]
#[Description("Update published job listings that have passed their expiration date to expired status.")]
class ExpireJobPosts extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(JobPostService $service)
    {
        $isDryRun = (bool) $this->option('dry-run');
        $graceDays = max(0, (int) $this->option('days')); 
        if ($isDryRun) {
            $this->components->warn('DRY RUN MODE: No records will be updated in the database.');
        }
        $this->components->info('Starting scan for expired job posts...');

        $expiredCount = $service->expireOverduePosts(
            graceDays: $graceDays,
            dryRun: $isDryRun
        );

        if ($expiredCount === 0) {
            $this->components->warn('No expired job posts found at the moment.');
        } else {
            $actionText = $isDryRun ? 'would be marked' : 'marked';
            $this->components->info("Operation completed: ({$expiredCount}) job post(s) {$actionText} as expired.");
        }

        $this->components->twoColumnDetail('Target Status', 'Expired');
        $this->components->twoColumnDetail('Updated Records', (string) $expiredCount);
        $this->components->twoColumnDetail('Grace Period', "{$graceDays} day(s)");
        $this->components->twoColumnDetail('Scan Time', now()->toDateTimeString());
        return self::SUCCESS;
    }
}
