<?php

namespace App\Models;

use App\Enums\JobType;
use App\Models\Traits\HasSkills;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use App\Observers\JobPostObserver;
use App\Enums\JobPostStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use App\Models\Scopes\PublishedPostScope;
#[ObservedBy(JobPostObserver::class)]
#[ScopedBy([PublishedPostScope::class])]
class JobPost extends Model
{
    use HasSkills;
    use HasFactory;
    protected $fillable= [
        'company_id',
        'salary',
        'location',
        'job_type'
    ];
    protected function casts(): array
    {
        return [
            'job_type' => JobType::class,
            'status' => JobPostStatus::class,
            'expires_at' => 'datetime',
        ];
    }
    public function Company()
    {
        return $this->belongsTo(Company::class);
    }
}
