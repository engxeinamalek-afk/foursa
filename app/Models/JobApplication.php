<?php

namespace App\Models;

use App\Models\Traits\HasAuditLogs;
use Illuminate\Database\Eloquent\Model;
use App\Enums\JobApplicationStatus;
use App\Models\Scopes\PublishedPostScope;
use App\Observers\JobApplicationObsercer;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use App\Observers\JobApplicationObserver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(JobApplicationObserver::class)]
class JobApplication extends Model
{
    use HasAuditLogs;
    use HasFactory;
    protected $fillable = [
        'job_post_id',
        'candidate_id',
    ];
    protected function casts(): array
    {
        return [
            'status' => JobApplicationStatus::class,
        ];
    }
    public function jobPost(): BelongsTo
    {
        return $this->belongsTo(JobPost::class);
    }
    public function jobPostWithoutScope(): BelongsTo
    {
        return $this->belongsTo(JobPost::class, 'job_post_id')
                    ->withoutGlobalScope(PublishedPostScope::class);
    }
}
