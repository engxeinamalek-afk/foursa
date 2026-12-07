<?php

namespace App\Providers;

use App\Models\Company;
use Illuminate\Support\ServiceProvider;
use App\Services\AttachmentUpload\UploadServiceInterface;
use App\Services\AttachmentUpload\LocalUploadService;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\App;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use App\Services\FileCheck\FileInspectorInterface;
use App\Services\FileCheck\LocalFileInspector;
class AppServiceProvider extends ServiceProvider
{
    use \App\Traits\ApiResponse;
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(UploadServiceInterface::class, LocalUploadService::class);
        $this->app->bind(FileInspectorInterface::class, LocalFileInspector::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::morphMap([
            'candidate' => \App\Models\User::class,
            'company' => \App\Models\Company::class,
            'job_post' => \App\Models\JobPost::class,
            'job_application' => \App\Models\JobApplication::class,
        ]);

        RateLimiter::for('job-applications', function (Request $request) {
            $userId = $request->user()?->id ?: $request->ip();
            
            $jobPost = $request->route('post') ?? $request->input('post_id');
            $jobPostId = is_object($jobPost) ? $jobPost->id : $jobPost;

            return [
                Limit::perMinutes(5, 5) // كل خمس دقائق خمس طلبات
                    ->by("user:{$userId}|job:{$jobPostId}") 
                    ->response(function (Request $request, array $headers) {
                        return $this->errorResponse(
                            message: "You have exceeded the maximum number of job applications allowed for this job. Please try again later.",
                            errors: [
                                'retry_after' => $headers['Retry-After'] ?? null,
                            ],
                            statusCode: 429,
                            headers: $headers
                        );
                    }),

                Limit::perHour(15)
                    ->by("user:{$userId}|all-jobs")
                    ->response(function (Request $request, array $headers) {
                        return $this->errorResponse(
                            message: "You have exceeded the hourly limit for job applications across the platform.",
                            errors: ['retry_after' => $headers['Retry-After'] ?? null],
                            statusCode: 429,
                            headers: $headers
                        );
                    }),
            ];
        });


    }
}
