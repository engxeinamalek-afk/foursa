<?php

// use App\Http\Controllers\Api\AuthController as ApiAuthController;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Owner\JobPostController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\Candidate\CVController;
use App\Http\Controllers\Api\V1\Candidate\JobApplicationController;
use App\Http\Controllers\Api\V1\HR\JobApplicationController as HRJobApplicationController;
use App\Http\Controllers\Api\V1\Owner\CompanyController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::prefix('/V1')->middleware('auth:sanctum')->group(function(){

    Route::prefix('candidate')->middleware('role:candidate')->group(function(){
        Route::post('/job-applications/{post}/apply', [JobApplicationController::class, 'store'])->middleware('throttle:job-applications');
        Route::post('/attachments', [CVController::class, 'store']);
    });

    Route::prefix('owner')->middleware('role:owner')->group(function(){
        Route::patch('/job-posts/{post}', [JobPostController::class, 'update']);
        Route::patch('/companies/{company}', [CompanyController::class, 'update']);
    });

    Route::prefix('hr')->middleware('role:hr')->group(function(){
        Route::patch('/job-applications/{jobApplication}', [HRJobApplicationController::class, 'updateStatus']);
    });
});