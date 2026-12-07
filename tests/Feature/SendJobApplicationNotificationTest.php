<?php

namespace Tests\Feature;

use App\Events\JobApplicationSubmitted;
use App\Listeners\SendJobApplicationNotification;
use App\Models\Company;
use App\Models\JobPost;
use App\Models\User;
use App\Notifications\NewJobApplicationNotification;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SendJobApplicationNotificationTest extends TestCase
{
    use RefreshDatabase;

    private const APPLICATION_ID = 201;
    private const CANDIDATE_ID = 55;

    public function test_notification_is_sent_to_hr_when_job_application_is_submitted(): void
    {
        config(['queue.default' => 'sync']);
        Notification::fake();

        $hr = User::factory()->HR()->create();
        $company = Company::factory()->create([
            'HR_id' => $hr->id,
        ]);
        $jobPost = JobPost::factory()->published()->create([
            'company_id' => $company->id,
        ]);

        JobApplicationSubmitted::dispatch(
            self::APPLICATION_ID,
            $jobPost->id,
            self::CANDIDATE_ID
        );

        Notification::assertSentTo(
            $hr,
            NewJobApplicationNotification::class,
            function (NewJobApplicationNotification $notification) use ($hr, $jobPost): bool {
                $data = $notification->toArray($hr);

                return $data['application_id'] === self::APPLICATION_ID &&
                       $data['job_post_id'] === $jobPost->id &&
                       $data['candidate_id'] === self::CANDIDATE_ID &&
                       $data['message'] === "Candidate with ID: " . self::CANDIDATE_ID . " has applied for job post #{$jobPost->id}";
            }
        );
    }


    public function test_no_notification_is_sent_if_job_post_does_not_exist(): void
    {
        config(['queue.default' => 'sync']);
        Notification::fake();

        $nonExistentJobPostId = 99999;

        JobApplicationSubmitted::dispatch(
            self::APPLICATION_ID,
            $nonExistentJobPostId,
            self::CANDIDATE_ID
        );

        Notification::assertNothingSent();
    }


    public function test_notification_listener_is_pushed_to_notifications_queue(): void
    {
        Queue::fake();

        $jobPostId = 10;

        JobApplicationSubmitted::dispatch(
            self::APPLICATION_ID,
            $jobPostId,
            self::CANDIDATE_ID
        );

        Queue::assertPushedOn('notifications', CallQueuedListener::class, function ($job) use ($jobPostId) {
            return $job->class === SendJobApplicationNotification::class &&
                   $job->data[0]->applicationId === self::APPLICATION_ID &&
                   $job->data[0]->jobPostId === $jobPostId &&
                   $job->data[0]->candidateId === self::CANDIDATE_ID;
        });
    }

    public function test_it_logs_error_when_listener_fails(): void
    {
        Log::spy();

        $jobPostId = 10;
        $errorMessage = 'Notification service unavailable';

        $event = new JobApplicationSubmitted(
            self::APPLICATION_ID,
            $jobPostId,
            self::CANDIDATE_ID
        );

        $listener = new SendJobApplicationNotification();

        $listener->failed($event, new \Exception($errorMessage));

        Log::shouldHaveReceived('error')
            ->once()
            ->withArgs(function (string $message, array $context) use ($jobPostId, $errorMessage): bool {
                return $message === 'Failed to send HR notification for job application.' &&
                       $context['application_id'] === self::APPLICATION_ID &&
                       $context['job_post_id'] === $jobPostId &&
                       $context['candidate_id'] === self::CANDIDATE_ID &&
                       $context['error_message'] === $errorMessage;
            });
    }
}
