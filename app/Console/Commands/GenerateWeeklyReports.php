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

#[Signature('reports:generate-weekly
    {company_id? : Optional ID of a specific company to generate a report for} 
    {--dry-run : Simulate the report dispatch without pushing jobs to the queue}')]
#[Description('Generate PDF reports weekly for each company')]
class GenerateWeeklyReports extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $companyId = $this->argument('company_id') ? (int) $this->argument('company_id') : null;
        $isDryRun = (bool) $this->option('dry-run');
        if ($isDryRun) {
            $this->components->warn('DRY RUN MODE: No jobs will be dispatched to the queue.');
        }
        $this->components->info('Starting weekly PDF report dispatch for companies...');
        $query = Company::query()
            ->when(
                $companyId,
                fn ($q) => $q->where('id', $companyId),
                fn ($q) => $q->whereHas('JobPosts')
            );

        if ($companyId && ! $query->exists()) {
            $this->components->error("Company with ID ({$companyId}) was not found.");
            return self::FAILURE;
        }
        $dispatchedCount = 0;

        $query->chunk(100, function ($companies) use (&$dispatchedCount ,  $isDryRun) {
            foreach ($companies as $company) {
                if (! $isDryRun) {
                    GenerateCompanyReportJob::dispatch($company);
                }
                $dispatchedCount++;
            }
        });

        if ($dispatchedCount === 0) {
            $this->components->warn('No active companies found with job posts at the moment.');
        } else {
            $actionText = $isDryRun ? 'would be dispatched' : 'dispatched';
            $this->components->info("Operation completed: ({$dispatchedCount}) report job(s) {$actionText} to the queue.");
        }

        $this->components->twoColumnDetail('Report Format', 'PDF (Simulated)');
        $this->components->twoColumnDetail('Dispatched Jobs', (string) $dispatchedCount);
        if ($companyId) {
            $this->components->twoColumnDetail('Target Company ID', (string) $companyId);
        }
        $this->components->twoColumnDetail('Execution Time', now()->toDateTimeString());

        return self::SUCCESS;

    }
}
