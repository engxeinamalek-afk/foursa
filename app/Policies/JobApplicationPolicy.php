<?php

namespace App\Policies;

use App\Models\User;
use App\Models\JobApplication;
class JobApplicationPolicy
{
    public Function UpdateStatus(User $user, JobApplication $jobApplication)
    {
        $hrId = $jobApplication->jobPostWithoutScope?->Company?->HR_id;

        return $user->id === $hrId;
    }
}
