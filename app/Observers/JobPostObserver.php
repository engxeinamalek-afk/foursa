<?php

namespace App\Observers;

use App\Models\JobPost;
use Illuminate\Support\Facades\Cache;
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
        $this->clearCompanyCache($jobPost->company_id);
    }

    /**
     * Handle the JobPost "updated" event.
     */
    public function updated(JobPost $jobPost): void
    {
       $relevantFields = ['location', 'salary', 'job_type', 'status'];

        if ($jobPost->wasChanged($relevantFields)) {
            $this->clearCompanyCache($jobPost->company_id);
        }
    }

    /**
     * Handle the JobPost "deleted" event.
     */
    public function deleted(JobPost $jobPost): void
    {
        $this->clearCompanyCache($jobPost->company_id);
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
    private function clearCompanyCache(?int $companyId): void
    {
        if ($companyId) {
            Cache::tags(["company_{$companyId}_job_posts"])->flush();
        }
    }
}
