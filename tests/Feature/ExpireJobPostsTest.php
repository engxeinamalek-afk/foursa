<?php

namespace Tests\Feature;

use App\Enums\JobPostStatus;
use App\Models\JobPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpireJobPostsTest extends TestCase
{
    use RefreshDatabase;
    public function test_it_expires_only_overdue_published_job_posts() : void
    {

        $expiredJob = JobPost::factory()->published()->create([
            'expires_at' => now()->subDay(),
        ]);

        $activeJob = JobPost::factory()->published()->create([
            'expires_at' => now()->addDay(),
        ]);

        $draftJob = JobPost::factory()->draft()->create([
            'expires_at' => now()->subDay(),
        ]);

        $closedJob = JobPost::factory()->closed()->create([
            'expires_at' => now()->subDay(),
        ]);

        $this->artisan('jobs:expire')
            ->expectsOutputToContain("Operation completed: (1) job post(s) marked as expired.")
            ->assertSuccessful(); 

        $this->assertEquals(JobPostStatus::Expired, $expiredJob->fresh()->status);
        $this->assertEquals(JobPostStatus::Published, $activeJob->fresh()->status);
        $this->assertEquals(JobPostStatus::Draft, $draftJob->fresh()->status);
        $this->assertEquals(JobPostStatus::Closed, $closedJob->fresh()->status);
    }

    public function test_it_outputs_warning_when_no_jobs_are_expired(): void
    {
        JobPost::factory()->published()->create([
            'expires_at' => now()->addWeek(),
        ]);

        $this->artisan('jobs:expire')
            ->expectsOutputToContain('No expired job posts found at the moment.')
            ->assertSuccessful();
    }

    public function test_it_respects_the_exact_expiration_boundary(): void
    {
        $this->freezeTime();

        $justExpiredJob = JobPost::factory()->published()->create([
            'expires_at' => now()->subSecond(),
        ]);

        $exactNowJob = JobPost::factory()->published()->create([
            'expires_at' => now(),
        ]);

        $aboutToExpireJob = JobPost::factory()->published()->create([
            'expires_at' => now()->addSecond(),
        ]);

        $this->artisan('jobs:expire')
            ->expectsOutputToContain('Operation completed: (2) job post(s) marked as expired.')
            ->assertSuccessful();

        $this->assertEquals(JobPostStatus::Expired, $justExpiredJob->fresh()->status);
        $this->assertEquals(JobPostStatus::Expired, $exactNowJob->fresh()->status);
        $this->assertEquals(JobPostStatus::Published, $aboutToExpireJob->fresh()->status);
    }

    public function test_dry_run_option_does_not_modify_database_records(): void
    {
        $expiredJob = JobPost::factory()->published()->create([
            'expires_at' => now()->subDay(),
        ]);

        $this->artisan('jobs:expire --dry-run')
            ->expectsOutputToContain('DRY RUN MODE: No records will be updated in the database.')
            ->expectsOutputToContain('Operation completed: (1) job post(s) would be marked as expired.')
            ->assertSuccessful();

        // التأكد من بقاء الحالة منشورة وعدم تعديلها في قاعدة البيانات
        $this->assertEquals(JobPostStatus::Published, $expiredJob->fresh()->status);
    }
    public function test_days_option_respects_grace_period(): void
    {
        $this->travelTo(now());

        $withinGracePeriodJob = JobPost::factory()->published()->create([
            'expires_at' => now()->subDays(2),
        ]);

        $beyondGracePeriodJob = JobPost::factory()->published()->create([
            'expires_at' => now()->subDays(4),
        ]);

        $this->artisan('jobs:expire --days=3')
            ->expectsOutputToContain('Operation completed: (1) job post(s) marked as expired.')
            ->assertSuccessful();

        $this->assertEquals(JobPostStatus::Published, $withinGracePeriodJob->fresh()->status);
        $this->assertEquals(JobPostStatus::Expired, $beyondGracePeriodJob->fresh()->status);
    }

    public function test_it_outputs_warning_when_no_expired_jobs_are_found(): void
    {
        JobPost::factory()->published()->create([
            'expires_at' => now()->addDays(5),
        ]);

        $this->artisan('jobs:expire')
            ->expectsOutputToContain('No expired job posts found at the moment.')
            ->assertSuccessful();
    }

}
