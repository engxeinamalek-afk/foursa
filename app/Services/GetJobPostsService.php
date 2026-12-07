<?php

namespace App\Services;

use App\Http\Resources\JobPostResource;
use App\Models\Company;
use App\Models\JobPost;
use Illuminate\Support\Facades\Cache;

class GetJobPostsService
{
    public function get(array $filters){
        return JobPost::query()
            ->select('id', 'slug', 'salary', 'location', 'job_type', 'status')
            ->inCity($filters['city'] ?? null)
            ->salaryMin($filters['min_salary'] ?? null)
            ->salaryMax($filters['max_salary'] ?? null)
            ->ofType($filters['job_type'] ?? null)
            ->latest()
            ->paginate(15);
    }
    public function getForCompany(int $page, Company $company): array{
        $cacheKey = "company_{$company->id}_jobs_page_{$page}";
        $cacheTag = "company_{$company->id}_job_posts";

        return Cache::tags([$cacheTag])->remember($cacheKey, now()->addHours(24), function () use ($company) {
            $jobPosts = $company->JobPosts()->latest()->paginate(15);

            return [
                'items' => JobPostResource::collection($jobPosts)->resolve(),
                'pagination' => [
                    'total' => $jobPosts->total(),
                    'count' => $jobPosts->count(),
                    'per_page' => $jobPosts->perPage(),
                    'current_page' => $jobPosts->currentPage(),
                    'total_pages' => $jobPosts->lastPage(),
                    'next_page_url' => $jobPosts->nextPageUrl(),
                    'prev_page_url' => $jobPosts->previousPageUrl(),
                ]
            ];
        });
    }
}
