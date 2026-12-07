<?php

namespace App\Jobs;

use App\Models\Company;
use App\Services\CompanyReportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateCompanyReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public Company $company) {
        $this->onQueue('reports');
    }

    public function handle(CompanyReportService $reportService): void
    {
        $reportService->generateWeeklyPdf($this->company);
    }
}
