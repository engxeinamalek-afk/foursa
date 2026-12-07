<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
class Skill extends Model
{
    protected $fillable=['name'];
    public function jobPosts(): MorphToMany
    {
        return $this->morphedByMany(JobPost::class, 'skillable');
    }
}
