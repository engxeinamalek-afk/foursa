<?php

namespace App\Models;

use App\Models\Traits\HasAuditLogs;
use Illuminate\Database\Eloquent\Model;
use App\Enums\JobApplicationStatus;
use App\Observers\JobApplicationObsercer;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use App\Observers\JobApplicationObserver;
#[ObservedBy(JobApplicationObserver::class)]
class JobApplication extends Model
{
    use HasAuditLogs;
    protected $fillable = [
        'job_post_id',
        'candidate_id',
        'status',
    ];
    protected function casts(): array
    {
        return [
            'status' => JobApplicationStatus::class,
        ];
    }
    public function jobPost()
    {
        return $this->belongsTo(JobPost::class);
    }
}
