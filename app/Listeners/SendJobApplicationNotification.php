<?php

namespace App\Listeners;

use App\Events\JobApplicationSubmitted;
use App\Models\Company;
use App\Models\JobPost;
use App\Notifications\NewJobApplicationNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Tries(2)]
#[Backoff([5, 15])]
#[Timeout(30)]
class SendJobApplicationNotification implements ShouldQueue
{
    public string $queue = 'notifications';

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
    public function handle(JobApplicationSubmitted $event): void
    {
        $post= JobPost::find($event->jobPostId);
        $hr= $post?->Company?->HR;
        if ($hr) {
            Notification::send(
                $hr,
                new NewJobApplicationNotification(
                    $event->applicationId,
                    $event->jobPostId,
                    $event->candidateId
                )
            );
        }
    }
    public function failed(JobApplicationSubmitted $event, Throwable $exception): void
    {
        Log::error('Failed to send HR notification for job application.', [
            'application_id' => $event->applicationId,
            'job_post_id'    => $event->jobPostId,
            'candidate_id'   => $event->candidateId,
            'error_message'  => $exception->getMessage(),
        ]);
    }
}
