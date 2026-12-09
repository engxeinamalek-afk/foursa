<?php

namespace Database\Seeders;

use App\Enums\JobApplicationStatus;
use App\Enums\JobPostStatus;
use App\Enums\UserRole;
use App\Models\JobApplication;
use App\Models\JobPost;
use App\Models\User;
use Illuminate\Database\Seeder;

class JobApplicationSeeder extends Seeder
{
    public function run(): void
    {
        $publishedJobs = JobPost::where('status', JobPostStatus::Published)->pluck('id');
        $candidates = User::where('role', UserRole::Candidate)->pluck('id');

        if ($publishedJobs->isEmpty() || $candidates->isEmpty()) {
            return;
        }

        // توليد كل الاحتمالات الممكنة بين الوظائف والمتقدمين وخلطها عشوائياً
        $uniquePairs = $publishedJobs->crossJoin($candidates)->shuffle();

        // أخذ 120 زوجاً فريداً (أو الحد الأقصى المتاح لتجنب تجاوز العدد الممكن)
        $selectedPairs = $uniquePairs->take(120);

        // إنشاء الطلبات باستخدام sequence لضمان عدم تكرار أي زوج
        JobApplication::factory($selectedPairs->count())
            ->sequence(fn ($sequence) => [
                'job_post_id'  => $selectedPairs[$sequence->index][0],
                'candidate_id' => $selectedPairs[$sequence->index][1],
                'status'       => fake()->randomElement(JobApplicationStatus::cases()),
            ])
            ->create();
    }
}
