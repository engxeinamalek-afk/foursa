<?php

namespace App\Http\Controllers\Api\V1\Candidate;

use App\Enums\JobApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobApplicationRequest;
use App\Http\Resources\JobPostResource;
use App\Models\JobApplication;
use App\Models\JobPost;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Resources\JobApplicationResource;
use Illuminate\Support\Facades\DB;
use App\Events\JobApplicationSubmitted;
class JobApplicationController extends Controller
{
    use ApiResponse;
    public function store(StoreJobApplicationRequest $request ,JobPost $post){
        $request->validated();
        $app= DB::transaction(function() use($post){
            $app= JobApplication::create(['job_post_id' => $post->id,
                                    'candidate_id' => Auth::user()->id]);
            JobApplicationSubmitted::dispatch($app->id, $post->id, Auth::user()->id);
            return $app;
        });

        return $this->successResponse(data:new JobApplicationResource($app->fresh()),
                                         message:'Job application submitted successfully',
                                         statusCode:201);
    }
}
