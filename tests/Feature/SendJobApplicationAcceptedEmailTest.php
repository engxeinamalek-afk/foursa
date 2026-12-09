<?php

namespace Tests\Feature;

use App\Events\JobApplicationAccepted;
use App\Listeners\SendJobApplicationAcceptedEmail;
use App\Models\User;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\TestCase;

class SendJobApplicationAcceptedEmailTest extends TestCase
{
    use RefreshDatabase;

    private const APPLICATION_ID = 105;

    public function test_acceptance_email_is_sent_when_job_application_is_accepted(): void
    {
        config(['queue.default' => 'sync']);

        $candidate = User::factory()->create([
            'email' => 'candidate@example.com',
        ]);

        Mail::shouldReceive('raw')
            ->once()
            ->withArgs(function (string $body, callable $callback) use ($candidate): bool {
                $message = Mockery::mock(Message::class);
                $message->shouldReceive('to')
                    ->once()
                    ->with($candidate->email)
                    ->andReturnSelf();
                $message->shouldReceive('subject')
                    ->once()
                    ->with("Congratulations! Your Job Application (#" . self::APPLICATION_ID . ") Has Been Accepted")
                    ->andReturnSelf();

                $callback($message);

                return str_contains($body, "ID: #" . self::APPLICATION_ID);
            });

        JobApplicationAccepted::dispatch($candidate->id, self::APPLICATION_ID);
    }

    public function test_no_email_is_sent_if_candidate_does_not_exist(): void
    {
        config(['queue.default' => 'sync']);
        
        // Mail::fake() only tracks Mailable classes and does not reliably catch Mail::raw() calls.
        // Using strict mocking on 'raw' ensures no plain-text email is dispatched.
        Mail::shouldReceive('raw')->never();

        $nonExistentCandidateId = 99999;

        JobApplicationAccepted::dispatch($nonExistentCandidateId, self::APPLICATION_ID);

    }

    public function test_acceptance_email_job_is_pushed_to_emails_queue(): void
    {
        Queue::fake();

        JobApplicationAccepted::dispatch(1, self::APPLICATION_ID);

        Queue::assertPushedOn('emails', CallQueuedListener::class, function ($job) {
            return $job->class === SendJobApplicationAcceptedEmail::class &&
                $job->data[0]->candidateId === 1 &&
                $job->data[0]->jobApplicationId === self::APPLICATION_ID;
        });

    }

    public function test_it_logs_error_when_listener_fails(): void
    {
        Log::spy();

        $event = new JobApplicationAccepted(1, self::APPLICATION_ID);
        $listener = new SendJobApplicationAcceptedEmail();

        $listener->failed($event, new \Exception('SMTP connection failed'));

        Log::shouldHaveReceived('error')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                return $message === 'Failed to send job application acceptance email.' &&
                    $context['application_id'] === self::APPLICATION_ID &&
                    $context['candidate_id'] === 1;
            });
    }


}
