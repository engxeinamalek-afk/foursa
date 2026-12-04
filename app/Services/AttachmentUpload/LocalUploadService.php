<?php

namespace App\Services\AttachmentUpload;

use App\Models\Attachment;
use App\Models\Image;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Storage;

class LocalUploadService implements UploadServiceInterface
{
    public function upload(array $data, Model $targetModel): Attachment
    {
        $oldPath = $targetModel->attachment?->path;

        $path = $data['attachment']->store('attachments', 'private_uploads');

        $attachment = $targetModel->attachment()->updateOrCreate(
            [], 
            ['path' => $path]
        );

        if ($oldPath && $oldPath !== $path && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        return $attachment;
    }

}
