<?php

namespace Tests\Feature;

use App\Models\JobApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\JobPost;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\DataProvider;
use App\Events\JobApplicationSubmitted;
use Illuminate\Support\Facades\Event;

class JobApplicationApplyTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Event::fake([
            JobApplicationSubmitted::class,
        ]);
    }

    // تقديم المرشح للطلب بنجاح
    public function  test_candidate_can_apply_for_a_job_successfully(): void
    {
        $candidate = User::factory()->candidate()->create();
        $jobPost = JobPost::factory()->published()->create();

        $response = $this->actingAs($candidate)
                    ->postJson("/api/V1/candidate/job-applications/{$jobPost->id}/apply")
                    ->assertStatus(201)
                    ->assertJsonPath('message', 'Job application submitted successfully');

        // التأكد من التخزين بالداتابيز
        $this->assertDatabaseHas('job_applications', [
            'candidate_id' => $candidate->id, 
            'job_post_id' => $jobPost->id,
        ]);



        $application = JobApplication::where('candidate_id', $candidate->id)
            ->where('job_post_id', $jobPost->id)
            ->firstOrFail();

        // التأكد من اطلاق الطلب
        Event::assertDispatched(JobApplicationSubmitted::class, function (JobApplicationSubmitted $event) use ($application, $jobPost, $candidate) {
            return $event->applicationId === $application->id
                && $event->jobPostId === $jobPost->id
                && $event->candidateId === $candidate->id;
        });
    }

    // فشل التقديم على وظيفة مانا منشورة
    #[DataProvider('unavailableJobStatusesProvider')]
    public function test_candidate_cannot_apply_for_an_unavailable_job(string $factoryState): void
    {
        $candidate = User::factory()->candidate()->create();
        
        // استدعاء الحالة ديناميكياً من الـ Factory (draft أو expired أو closed)
        $jobPost = JobPost::factory()->{$factoryState}()->create();

        $response = $this->actingAs($candidate)
                    ->postJson("/api/V1/candidate/job-applications/{$jobPost->id}/apply")
                    ->assertStatus(404)
                    ->assertJsonPath('message', 'Resource not found.');

        // التأكد انو ما تم التخزين بقاعدة الداتابيز
        $this->assertDatabaseMissing('job_applications', [
            'candidate_id' => $candidate->id,
            'job_post_id' => $jobPost->id,
        ]);
        Event::assertNotDispatched(JobApplicationSubmitted::class);
    }

    public static function unavailableJobStatusesProvider(): array
    {
        return [
            'draft job'   => ['draft'],
            'expired job' => ['expired'],
            'closed job'  => ['closed'],
        ];
    }


    // فشل التقديم ع نفس الوظيفة مرتين من نفس المرشح
    public function test_candidate_cannot_duplicate_job_application_for_same_post():void
    {
        $candidate = User::factory()->candidate()->create();
        $jobPost = JobPost::factory()->published()->create();

        JobApplication::create([
            'candidate_id' => $candidate->id,
            'job_post_id' => $jobPost->id,
        ]);
        $response = $this->actingAs($candidate)
            ->postJson("/api/V1/candidate/job-applications/{$jobPost->id}/apply");

        $response->assertStatus(422)
                ->assertJsonValidationErrorFor('job_post_id');
                
        $this->assertDatabaseCount('job_applications', 1);
        Event::assertNotDispatched(JobApplicationSubmitted::class);

    }

    // اختبار الrate limiting ع نفس الوظيفة
    public function test_rate_limit_for_same_job_application_exceeds_5_attempts(): void
    {
        $candidate = User::factory()->candidate()->create();
        $jobPost = JobPost::factory()->published()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($candidate)
                ->postJson("/api/V1/candidate/job-applications/{$jobPost->id}/apply");
        }

        $response = $this->actingAs($candidate)
                        ->postJson("/api/V1/candidate/job-applications/{$jobPost->id}/apply");

        $response->assertStatus(429)
                ->assertJsonPath('message', 'Too many requests. You have exceeded the allowed limit, please try again later.')
                ->assertJsonStructure(['errors' => ['retry_after']]);
        Event::assertDispatchedTimes(JobApplicationSubmitted::class, 1);
    }

    // اختبار الrate limiting ع الوظائف بشكل عام
    public function test_rate_limit_across_all_jobs_exceeds_15_attempts_per_hour(): void
    {
        $candidate = User::factory()->candidate()->create();
        // إنشاء 16 وظيفة مختلفة
        $jobPosts = JobPost::factory()->published()->count(16)->create();

        // التقديم على 15 وظيفة مختلفة بنجاح
        for ($i = 0; $i < 15; $i++) {
            $this->actingAs($candidate)
                ->postJson("/api/V1/candidate/job-applications/{$jobPosts[$i]->id}/apply")
                ->assertCreated();
        }

        // المحاولة رقم 16 على وظيفة جديدة يجب أن تُرفض برمز 429
        $response = $this->actingAs($candidate)
                        ->postJson("/api/V1/candidate/job-applications/{$jobPosts[15]->id}/apply");

        $response->assertStatus(429)
                ->assertJsonPath('message', 'Too many requests. You have exceeded the allowed limit, please try again later.');
        Event::assertDispatchedTimes(JobApplicationSubmitted::class, 15);
    }

    // فشل المالك وال hr و الادمن بالتقديم عوظيفة
    #[DataProvider('unauthorizedRolesProvider')]
    public function test_non_candidate_users_cannot_apply_for_a_job(string $roleState): void
    {
        $user = User::factory()->{$roleState}()->create();
        $jobPost = JobPost::factory()->published()->create();

        $response = $this->actingAs($user)
                    ->postJson("/api/V1/candidate/job-applications/{$jobPost->id}/apply");

        $this->assertDatabaseMissing('job_applications', [
            'candidate_id' => $user->id,
            'job_post_id' => $jobPost->id,
        ]);
        $response->assertStatus(403)
                ->assertJsonPath('message','Access denied: Unauthorized operation.');
        Event::assertNotDispatched(JobApplicationSubmitted::class);
    }

    public static function unauthorizedRolesProvider(): array
    {
        return [
            'owner role' => ['owner'],
            'hr role'    => ['HR'],
            'admin role' => ['admin'],
        ];
    }


    // فشل المستخدم يلي مانو مسجل دخول من التقديم عوظيفة
    public function test_guest_cannot_apply_for_a_job(): void
    {
        $jobPost = JobPost::factory()->published()->create();

        $this->postJson("/api/V1/candidate/job-applications/{$jobPost->id}/apply")
            ->assertUnauthorized()
            ->assertJsonPath('message','Unauthorized. Please log in first to access this resource.' );
        Event::assertNotDispatched(JobApplicationSubmitted::class);
    }




}
