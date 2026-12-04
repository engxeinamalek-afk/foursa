<?php

namespace App\Http\Controllers\Api\V1\Candidate;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCVRequest;
use Illuminate\Http\Request;
use App\Services\AttachmentUpload\UploadServiceInterface;
use App\Traits\ApiResponse;
use App\Http\Resources\AttachmentResource;

class CVController extends Controller
{
    use ApiResponse;
    public function store(StoreCVRequest $request, UploadServiceInterface $service){
        $data= $request->validated();

        $attachment= $service->upload($data, $request->user());

        return $this->successResponse(new AttachmentResource($attachment), 'CV uploaded successfully', 201);
    }
}
