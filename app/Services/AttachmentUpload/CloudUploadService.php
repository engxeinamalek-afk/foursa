<?php

namespace App\Services\AttachmentUpload;

use App\Models\Attachment;
use Illuminate\Database\Eloquent\Model;
use App\Models\Image;
class CloudUploadService implements UploadServiceInterface
{
    public function upload(array $data, Model $targetModel): Attachment
    {
        // 
    }
}
