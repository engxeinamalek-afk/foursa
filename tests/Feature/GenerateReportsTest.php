<?php

namespace Tests\Feature;

use App\Jobs\GenerateCompanyReportJob;
use App\Models\Company;
use App\Models\JobPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class GenerateReportsTest extends TestCase
{
    use RefreshDatabase;
    public function test_dry_run_option_does_not_dispatch_any_jobs(): void
    {
        Queue::fake();

        $company = Company::factory()->create();
        JobPost::factory()->published()->create([
            'company_id' => $company->id,
        ]);

        $this->artisan('reports:generate-weekly --dry-run')
            ->expectsOutputToContain('DRY RUN MODE')
            ->expectsOutputToContain('(1) report job(s) would be dispatched')
            ->assertSuccessful();

        // التأكد من عدم إرسال أي مهمة إلى الطابور
        Queue::assertNothingPushed();
    }

    public function test_company_id_argument_dispatches_job_only_for_specified_company(): void
    {
        Queue::fake();

        $targetCompany = Company::factory()->create();
        JobPost::factory()->create([
            'company_id' => $targetCompany->id,
        ]);

        $otherCompany = Company::factory()->create();
        JobPost::factory()->create([
            'company_id' => $otherCompany->id,
        ]);

        $this->artisan("reports:generate-weekly {$targetCompany->id}")
            ->expectsOutputToContain('Operation completed: (1) report job(s) dispatched to the queue.')
            ->assertSuccessful();

        // التأكد من إرسال المهمة للشركة المحددة فقط
        Queue::assertPushed(GenerateCompanyReportJob::class, function ($job) use ($targetCompany) {
            return $job->company->id === $targetCompany->id;
        });

        Queue::assertPushed(GenerateCompanyReportJob::class, 1);
    }

    public function test_it_fails_when_specified_company_id_does_not_exist(): void
    {
        Queue::fake();

        $this->artisan('reports:generate-weekly 9999')
            ->expectsOutputToContain('Company with ID (9999) was not found.')
            ->assertFailed();

        Queue::assertNothingPushed();
    }

    public function test_it_outputs_warning_when_no_companies_with_job_posts_exist(): void
    {
        Queue::fake();

        // إنشاء شركة بدون وظائف
        Company::factory()->create();

        $this->artisan('reports:generate-weekly')
            ->expectsOutputToContain('No active companies found with job posts at the moment.')
            ->assertSuccessful();

        Queue::assertNothingPushed();
    }
}
