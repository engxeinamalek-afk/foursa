<?php

namespace App\Http\Controllers\Api\V1\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLogoRequest;
use App\Http\Resources\AttachmentResource;
use Illuminate\Http\Request;
use App\Services\AttachmentUpload\UploadServiceInterface;
use App\Traits\ApiResponse;

class LogoController extends Controller
{
    use ApiResponse;
    public function store(StoreLogoRequest $request, UploadServiceInterface $service){
        $data= $request->validated();
        $company= $request->user()->company;
        
        $attachment= $service->upload($data, $company);

        return $this->successResponse(new AttachmentResource($attachment), 'Logo uploaded successfully', 201);
    }
}
