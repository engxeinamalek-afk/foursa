<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
class Skill extends Model
{
    public function jobPosts(): MorphToMany
    {
        return $this->morphedByMany(JobPost::class, 'skillable');
    }
}
