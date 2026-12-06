<?php

namespace App\Listeners;

use App\Events\JobApplicationAccepted;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Timeout;
use Throwable;

#[Tries(3)]
#[Backoff([5, 15, 20])]
#[Timeout(60)]
class SendJobApplicationAcceptedEmail implements ShouldQueue
{
    public string $queue = 'emails';
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(JobApplicationAccepted $event): void
    {
        $candidate= User::find($event->candidateId);
        if ($candidate) {
            $body = "Hello,\n\nWe are pleased to inform you that your job application (ID: #{$event->jobApplicationId}) has been accepted. We will reach out to you soon regarding the next steps.\n\nBest regards.";

            Mail::raw($body, function ($message) use ($event, $candidate) {
                $message->to($candidate->email)
                        ->subject("Congratulations! Your Job Application (#{$event->jobApplicationId}) Has Been Accepted");
            });
        }
    }
    public function failed(JobApplicationAccepted $event, Throwable $exception): void
    {
        Log::error('Failed to send job application acceptance email.', [
            'application_id'  => $event->jobApplicationId,
            'candidate_id' => $event->candidateId,
            'error_message'   => $exception->getMessage(),
        ]);
    }
}
