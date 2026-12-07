<?php

namespace App\Http\Controllers\Api\V1\Candidate;

use App\Http\Controllers\Controller;
use App\Http\Requests\GetJobPostsRequest;
use App\Http\Resources\JobPostResource;
use App\Models\Company;
use App\Services\GetJobPostsService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class JobPostController extends Controller
{
    use ApiResponse;
    public function __construct(private GetJobPostsService $service){    }
    public function index(GetJobPostsRequest $request)
    {
        $filters = $request->validated();

        $jobPosts= $this->service->get($filters);

        return $this->successResponse(message: "Job posts retrieved successfully!",
                                        data:[
                                            'job_posts' => JobPostResource::collection($jobPosts),
                                            'pagination' => [
                                                'total' => $jobPosts->total(),
                                                'count' => $jobPosts->count(),
                                                'current_page' => $jobPosts->currentPage(),
                                                'total_pages' => $jobPosts->lastPage(),
                                                'next_page_url' => $jobPosts->nextPageUrl(),
                                                'prev_page_url' => $jobPosts->previousPageUrl(),
                                            ]
                                        ]);
    }
    public function companyJobPosts(Request $request, Company $company)
    {
        $page = $request->input('page', 1);
        
        $data= $this->service->getForCompany($page, $company);

        return $this->successResponse(
            message: "Company job posts retrieved successfully!",
            data: $data
        );
    }
}
