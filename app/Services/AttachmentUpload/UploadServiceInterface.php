<?php

namespace App\Services\AttachmentUpload;

use App\Models\Attachment;
use App\Models\Image;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\File\UploadedFile;
interface UploadServiceInterface
{
    public function upload(array $data, Model $targetModel): Attachment;
}
