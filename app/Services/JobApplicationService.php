<?php

namespace App\Services;

use App\Enums\JobApplicationStatus;
use App\Enums\JobPostStatus;
use App\Events\JobApplicationAccepted;
use App\Exceptions\CannotUpdateJobApplicationStatus;
use App\Exceptions\JobPostNonPuplished;
use App\Http\Resources\JobApplicationResource;
use App\Models\JobApplication;
use Illuminate\Support\Facades\DB;

class JobApplicationService
{
    public function updateStatus(JobApplication $jobApplication, string $status): JobApplication{
        $jobPost = $jobApplication->jobPostWithoutScope;
        if (! $jobPost || $jobPost->status !== JobPostStatus::Published) {
            throw new JobPostNonPuplished(message:"Cannot update the application because the associated job post is not published.",
                                            errors:['job_post' => "job post is {$jobPost->status->value}"]);
        }
        if($status === $jobApplication->status->value){
            throw new CannotUpdateJobApplicationStatus(message: "Job application status is already {$status}.",
                                                        errors:['job_application_status' => "$status"]);            
        }
        return DB::transaction(function() use($jobApplication, $status){
            $jobApplication->status=$status;
            $jobApplication->save();
            if($jobApplication->status === JobApplicationStatus::Accepted){
                JobApplicationAccepted::dispatch($jobApplication->candidate_id, $jobApplication->id);
            }
            return $jobApplication;
        });
    }
}
