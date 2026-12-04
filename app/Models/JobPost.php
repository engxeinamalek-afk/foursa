<?php

namespace App\Models;

use App\Enums\JobType;
use App\Models\Traits\HasSkills;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use App\Observers\JobPostObserver;
use App\Enums\JobPostStatus;
#[ObservedBy(JobPostObserver::class)]
class JobPost extends Model
{
    use HasSkills;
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
        ];
    }
    public function Company()
    {
        return $this->belongsTo(Company::class);
    }
}
