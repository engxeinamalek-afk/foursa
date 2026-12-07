<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Models\Company;
use App\Jobs\GenerateCompanyReportJob;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

#[Signature('reports:generate-weekly')]
#[Description('Generate PDF reports weekly for each company')]
class GenerateWeeklyReports extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->components->info('Starting weekly PDF report dispatch for companies...');
        $dispatchedCount = 0;

        Company::whereHas('JobPosts')->chunk(100, function ($companies) use (&$dispatchedCount) {
            foreach ($companies as $company) {
                GenerateCompanyReportJob::dispatch($company);
                $dispatchedCount++;
            }
        });

        if ($dispatchedCount === 0) {
            $this->components->warn('No active companies found with job posts at the moment.');
        } else {
            $this->components->info("Operation completed: ({$dispatchedCount}) report job(s) dispatched to the queue.");
        }

        $this->components->twoColumnDetail('Report Format', 'PDF (Simulated)');
        $this->components->twoColumnDetail('Dispatched Jobs', (string) $dispatchedCount);
        $this->components->twoColumnDetail('Execution Time', now()->toDateTimeString());

        return self::SUCCESS;

    }
}
