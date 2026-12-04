<?php

namespace App\Http\Controllers\Api\V1\HR;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\JobApplication;
use App\Http\Requests\UpdateJobApplicationRequest;
use App\Http\Resources\JobApplicationResource;
use App\Traits\ApiResponse;
class JobApplicationController extends Controller
{
    use ApiResponse;
    public function updateStatus(UpdateJobApplicationRequest $request, JobApplication $jobApplication)
    {
        $jobApplication->status=$request->validated()['status'];
        $jobApplication->save();

        return $this->successResponse(new JobApplicationResource($jobApplication),
                                        'Job application status updated successfully.');
    }
}
