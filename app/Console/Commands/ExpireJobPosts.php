<?php

namespace App\Console\Commands;

use App\Services\JobPostService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;
#[Signature('jobs:expire')]
#[Description("Update published job listings that have passed their expiration date to expired status.")]
class ExpireJobPosts extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(JobPostService $service)
    {
        $this->components->info('Starting scan for expired job posts...');
        
        try{
            $expiredCount = $service->expireOverduePosts();

            if ($expiredCount === 0) {
                $this->components->warn('No expired job posts found at the moment.');
            } else {
                $this->components->info("Operation completed: ({$expiredCount}) job post(s) marked as expired.");
            }

            $this->components->twoColumnDetail('Target Status', 'Expired');
            $this->components->twoColumnDetail('Updated Records', (string) $expiredCount);
            $this->components->twoColumnDetail('Scan Time', now()->toDateTimeString());

            return self::SUCCESS;
        }catch(Throwable $e){
            $this->components->error('An error occurred while updating expired job posts: ' . $e->getMessage());
            return self::FAILURE;

        }
    }
}
