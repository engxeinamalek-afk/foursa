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
use Illuminate\Database\Eloquent\Builder;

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
        'job_type',
        'expires_at'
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

    // local scopes
    public function scopeInCity(Builder $query, ?string $city): Builder
    {
        if (blank($city)) {
            return $query;
        }

        // تهريب رموز LIKE لمنع Wildcard Injection
        $escapedCity = addcslashes(trim($city), '%_\\');

        return $query->where('location', 'LIKE', "%{$escapedCity}%");
    }

    public function scopeSalaryMin(Builder $query, mixed $minSalary): Builder
    {
        if (! is_numeric($minSalary)) {
            return $query;
        }

        return $query->where('salary', '>=', (float) $minSalary);
    }

    public function scopeSalaryMax(Builder $query, mixed $maxSalary): Builder
    {
        if (! is_numeric($maxSalary)) {
            return $query;
        }

        return $query->where('salary', '<=', (float) $maxSalary);
    }

    public function scopeOfType(Builder $query, JobType|string|null $type): Builder
    {
        if (blank($type)) {
            return $query;
        }

        $enumValue = $type instanceof JobType 
            ? $type 
            : JobType::tryFrom((string) $type);

        if (! $enumValue) {
            return $query;
        }

        return $query->where('job_type', $enumValue->value);
    }
}
