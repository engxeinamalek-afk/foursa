<?php

namespace App\Services;

use App\Enums\JobPostStatus;
use App\Models\Company;
use Illuminate\Support\Facades\DB;
use App\Models\JobPost;
class JobPostService
{
    public function storeJobPost(Array $data,Company $company)
    {
        return DB::transaction(function () use ($data, $company) {
            $skillIds = $data['skills'];
            unset($data['skills']);

            $data['company_id'] = $company->id;

            // Create the job post
            $post = JobPost::create($data);

            // Attach skills to the job post
            $post->skills()->attach($skillIds);

            return $post;
        });
    }

    public function expireOverduePosts(
        int $graceDays = 0,
        bool $dryRun = false
    ): int
    {
        $cutoffDate = now()->subDays($graceDays);

        $query = JobPost::where('status', JobPostStatus::Published)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $cutoffDate);

        if ($dryRun) {
            return $query->count();
        }

        return $query->update([
            'status' => JobPostStatus::Expired,
        ]);
    }
}
