<?php

// use App\Http\Controllers\Api\AuthController as ApiAuthController;

use App\Http\Controllers\Api\V1\Admin\CompanyController as AdminCompanyController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Owner\JobPostController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\Candidate\CVController;
use App\Http\Controllers\Api\V1\Candidate\JobApplicationController;
use App\Http\Controllers\Api\V1\Candidate\JobPostController as CandidateJobPostController;
use App\Http\Controllers\Api\V1\Candidate\SkillController;
use App\Http\Controllers\Api\V1\HR\JobApplicationController as HRJobApplicationController;
use App\Http\Controllers\Api\V1\Owner\CompanyController;
use App\Http\Controllers\Api\V1\Owner\LogoController;

Route::post('/V1/register', [AuthController::class, 'register']);
Route::post('/V1/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::delete('/V1/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

Route::prefix('/V1')->middleware('auth:sanctum')->group(function(){

    Route::prefix('candidate')->middleware('role:candidate')->group(function(){
        Route::post('/job-applications/{post}/apply', [JobApplicationController::class, 'store'])->middleware('throttle:job-applications');
        Route::post('/attachments', [CVController::class, 'store']);
        Route::get('/job-posts', [CandidateJobPostController::class, 'index']);
        Route::get('/job-posts/{company}', [CandidateJobPostController::class, 'companyJobPosts']);
        Route::post('/skillables', [SkillController::class, 'sync']);
    });

    Route::prefix('owner')->middleware('role:owner')->group(function(){
        Route::patch('/job-posts/{post}', [JobPostController::class, 'update']);
        Route::post('/job-posts', [JobPostController::class, 'store']);
        Route::patch('/companies/{company}', [CompanyController::class, 'update']);
        Route::post('/attachments/logo', [LogoController::class, 'store']);
    });

    Route::prefix('hr')->middleware('role:hr')->group(function(){
        Route::patch('/job-applications/{jobApplication}', [HRJobApplicationController::class, 'updateStatus']);
    });
    Route::prefix('admin')->middleware('role:admin')->group(function(){
        Route::patch('/companies/{company}', [AdminCompanyController::class, 'verify']);
    });
});