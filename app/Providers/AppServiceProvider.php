<?php

namespace App\Providers;

use App\Models\Company;
use Illuminate\Support\ServiceProvider;
use App\Services\AttachmentUpload\UploadServiceInterface;
use App\Services\AttachmentUpload\LocalUploadService;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\App;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(UploadServiceInterface::class, LocalUploadService::class);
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
    }
}
