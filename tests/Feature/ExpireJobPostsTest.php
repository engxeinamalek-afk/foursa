<?php

namespace Tests\Feature;

use App\Enums\JobPostStatus;
use App\Models\JobPost;
use App\Services\JobPostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class ExpireJobPostsTest extends TestCase
{
    use RefreshDatabase;
    public function test_it_expires_published_job_posts_that_have_passed_their_expiration_date(): void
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

}
