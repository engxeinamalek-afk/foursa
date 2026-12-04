<?php

namespace App\Http\Controllers\Api\V1\Candidate;

use App\Enums\JobApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\JobPostResource;
use App\Models\JobApplication;
use App\Models\JobPost;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Resources\JobApplicationResource;
class JobApplicationController extends Controller
{
    use ApiResponse;
    public function store(JobPost $post){
        $app= JobApplication::create(['job_post_id' => $post->id,
                                'candidate_id' => Auth::user()->id,
                                'status' => JobApplicationStatus::Applied]);
        return $this->successResponse(data:new JobApplicationResource($app),
                                         message:'Job application submitted successfully',
                                         statusCode:201);
    }
}
