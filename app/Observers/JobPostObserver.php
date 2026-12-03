<?php

namespace App\Observers;

use App\Models\JobPost;
use Illuminate\Support\Str;
class JobPostObserver
{
    public function creating(JobPost $jobPost): void
    {
        $jobPost->slug = 'job-' . strtolower((string) Str::ulid());
    }

    /**
     * Handle the JobPost "created" event.
     */
    public function created(JobPost $jobPost): void
    {
        //
    }

    /**
     * Handle the JobPost "updated" event.
     */
    public function updated(JobPost $jobPost): void
    {
        //
    }

    /**
     * Handle the JobPost "deleted" event.
     */
    public function deleted(JobPost $jobPost): void
    {
        //
    }

    /**
     * Handle the JobPost "restored" event.
     */
    public function restored(JobPost $jobPost): void
    {
        //
    }

    /**
     * Handle the JobPost "force deleted" event.
     */
    public function forceDeleted(JobPost $jobPost): void
    {
        //
    }
}
