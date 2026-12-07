<?php

namespace App\Services\AttachmentUpload;

use App\Models\Attachment;
use App\Models\Image;
use App\Services\FileCheck\FileInspectorInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LocalUploadService implements UploadServiceInterface
{
    public function __construct(
        protected FileInspectorInterface $fileInspector
    ) {}
    public function upload(array $data, Model $targetModel): Attachment
    {
        if (! $this->fileInspector->inspect($data['attachment'])) {
            throw ValidationException::withMessages([
                'attachment' => "Security check failed: The file is corrupted or contains unsafe content.",
            ]);
        }
        $oldPath = $targetModel->attachment?->path;

        $path = $data['attachment']->store('attachments', 'private_uploads');

        $attachment = $targetModel->attachment()->updateOrCreate(
            [], 
            ['path' => $path]
        );

        if ($oldPath && $oldPath !== $path && Storage::disk('private_uploads')->exists($oldPath)) {
            Storage::disk('private_uploads')->delete($oldPath);
        }

        return $attachment;
    }

}
