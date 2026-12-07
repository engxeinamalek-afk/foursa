<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\HasAttachment;
use App\Models\Traits\HasAuditLogs;
use App\Observers\CompanyObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[ObservedBy(CompanyObserver::class)]
class Company extends Model
{
    use HasAttachment, HasAuditLogs;
    use HasFactory;
    protected $fillable = [
        'owner_id',
        'HR_id',
        'name',    ]; // ما ضفت is_verified لانو الادمن بغيرا بsave
    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
        ];
    }
    public function HR(): BelongsTo{
        return $this->belongsTo(User::class, 'HR_id');
    }
    public function JobPosts(): HasMany{
        return $this->hasMany(JobPost::class);
    }
    public function JobApplications():HasManyThrough{
        return $this->hasManyThrough(JobApplication::class,
                                        JobPost::class,
                                        'company_id',
                                        'job_post_id','id','id');
    }
}
