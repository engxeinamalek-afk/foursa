<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Support\Facades\Storage;

class CompanyReportService
{
    public function generateWeeklyPdf(Company $company): string
    {
        $lastWeek = now()->subWeek();

        $newApplications = $company->JobApplications()
            ->where('job_applications.created_at', '>=', $lastWeek)
            ->count();

        $jobPosts = $company->JobPosts()
            ->where('job_posts.created_at', '>=', $lastWeek)
            ->count();

        $content = "=== Weekly report for: {$company->name} company ===\n"
                 . "Date: " . now()->format('Y-m-d') . "\n"
                 . "Jobs posts number: {$jobPosts}\n"
                 . "Number of new applicants : {$newApplications}\n"
                 . "==========================================";

        $fileName = "reports/company_{$company->id}_" . now()->format('Y_m_d') . ".pdf";
        Storage::put($fileName, $content);

        return $fileName;
    }
}
