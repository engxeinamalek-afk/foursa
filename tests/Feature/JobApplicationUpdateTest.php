<?php

namespace Tests\Feature;

use App\Events\JobApplicationAccepted;
use App\Listeners\SendJobApplicationNotification;
use App\Models\Company;
use App\Models\JobApplication;
use App\Models\JobPost;
use App\Models\User;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class JobApplicationUpdateTest extends TestCase
{
    use RefreshDatabase;
    // فشل الhr من قبول طلب لغير شركة
    public function test_hr_cannot_update_status_for_job_application_for_another_company():void
    {
        Event::fake([JobApplicationAccepted::class]);
        $hr = User::factory()->hr()->create();
        $app= JobApplication::factory()->create([
            'status' => 'applied'
        ]);

        $response= $this->actingAs($hr)
            ->patchJson("/api/V1/hr/job-applications/{$app->id}", [
                'status' => 'accepted',
            ]);
        $response->assertStatus(403)
                ->assertJsonPath('message','Access denied: Unauthorized operation.');
        $this->assertDatabaseMissing('job_applications', [
            'id' => $app->id,
            'status' => 'accepted'
        ]);
        Event::assertNotDispatched(JobApplicationAccepted::class);

    }
    // فشل الhr من تعديل حالة طلب لوظيفة غير منشورة
    public function test_hr_cannot_update_status_for_job_application_for_job_post_not_puplished(){
        Event::fake([JobApplicationAccepted::class]);
        
        $hr = User::factory()->hr()->create();
        $company = Company::factory()->create([
            'HR_id' => $hr->id,
        ]);
        $post = JobPost::factory()->closed()->create([
            'company_id' => $company->id,
        ]);
        $application = JobApplication::factory()->create([
            'job_post_id' => $post->id,
            'status' => 'applied',
        ]);
        $response= $this->actingAs($hr)
            ->patchJson("/api/V1/hr/job-applications/{$application->id}", [
                'status' => 'accepted',
            ]);
        $response->assertStatus(409);
        $response->assertJsonPath('message', "Cannot update the application because the associated job post is not published.");
        $this->assertDatabaseMissing('job_applications', [
            'id' => $application->id,
            'status' => 'accepted'
        ]);
        Event::assertNotDispatched(JobApplicationAccepted::class);
    }

    // اختبار ان الحدث يطلق المستمع في الطابور
    public function test_event_pushes_listener_to_queue(): void
    {
        Queue::fake();

        $candidate = User::factory()->candidate()->create();
        $jobPost = JobPost::factory()->published()->create();

        $response = $this->actingAs($candidate)
                    ->postJson("/api/V1/candidate/job-applications/{$jobPost->id}/apply")
                    ->assertCreated();

        Queue::assertPushedOn('notifications', CallQueuedListener::class, function (CallQueuedListener $job) {
            return $job->class === SendJobApplicationNotification::class;
        });
    }

    // التعديل الى نفس الحالة
    public function test_response_when_no_changes_in_status():void{    
        Event::fake([JobApplicationAccepted::class]);
        $hr = User::factory()->hr()->create();
        $company = Company::factory()->create([
            'HR_id' => $hr->id,
        ]);
        $post = JobPost::factory()->published()->create([
            'company_id' => $company->id,
        ]);
        $application = JobApplication::factory()->create([
            'job_post_id' => $post->id,
            'status' => 'accepted',
        ]);

        $response= $this->actingAs($hr)
            ->patchJson("/api/V1/hr/job-applications/{$application->id}", [
                'status' => 'accepted',
            ]);

        $response->assertStatus(409);
        $response->assertJsonPath('message', "Job application status is already accepted.");

        Event::assertNotDispatched(JobApplicationAccepted::class);

    }
}
