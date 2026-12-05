<?php

namespace App\Http\Controllers\Api\V1\Candidate;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\SyncCandidateSkillsRequest;
use App\Http\Resources\SkillResource;
use App\Traits\ApiResponse;
class SkillController extends Controller
{
    use ApiResponse;
    public function sync(SyncCandidateSkillsRequest $request)
    {
        $user = $request->user();

        $user->skills()->sync($request->validated('skills'));

        return $this->successResponse(
            data: SkillResource::collection($user->skills),
            message: 'Candidate skills updated successfully!'
        );
    }
}
