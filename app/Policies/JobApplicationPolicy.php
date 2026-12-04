<?php

namespace App\Policies;

use App\Models\User;
use App\Models\JobApplication;
class JobApplicationPolicy
{
    public Function UpdateStatus(User $user, JobApplication $jobApplication)
    {
        return $user->id === $jobApplication->JobPost?->Company?->HR_id;
    }
}
