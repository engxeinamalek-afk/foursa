<?php

namespace App\Http\Controllers\Api\V1\Owner;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\StoreJobPostRequest;
use App\Traits\ApiResponse;
use App\Services\JobPostService;
use App\Http\Resources\JobPostResource;
class JobPostController extends Controller
{
    use ApiResponse;
    public function store(StoreJobPostRequest $request, JobPostService $jobPostService){
        $data= $request->validated();

        $company= $request->user()->company;

        $post = $jobPostService->storeJobPost($data, $company);

        return $this->successResponse(data:JobPostResource::make($post->load('skills')), 
                                        message:"Post stored successfully!", statusCode:201);
    }
}
