<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\JobApplication;
use App\Models\JobPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Illuminate\Support\Facades\Event;
use App\Events\JobApplicationAccepted;
class JobApplicationObserverTest extends TestCase
{
    use RefreshDatabase;
    public function test_hr_can_update_application_status_and_creates_audit_log(): void
    {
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
            'status' => 'applied',
        ]);

        $this->actingAs($hr)
            ->patchJson("/api/V1/hr/job-applications/{$application->id}", [
                'status' => 'accepted',
            ])
            ->assertOk();

        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'status' => 'accepted',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_id' => $application->id,
            'auditable_type' => 'job_application',
            'user_id' => $hr->id,
        ]);

        $auditLog = $application->auditLogs()->first();

        $this->assertNotNull($auditLog);
        $this->assertEquals(['status' => 'applied'], $auditLog->old_values);
        $this->assertEquals(['status' => 'accepted'], $auditLog->new_values);
        
        Event::assertDispatched(JobApplicationAccepted::class, function (JobApplicationAccepted $event) use ($application) {
            return $event->candidateId === $application->candidate_id
                && $event->jobApplicationId === $application->id;
        });

    }

}
