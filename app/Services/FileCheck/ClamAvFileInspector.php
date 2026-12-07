<?php

namespace App\Services\FileCheck;

use Illuminate\Http\UploadedFile;

class ClamAvFileInspector implements FileInspectorInterface
{
    public function inspect(UploadedFile $file): bool
    {
        // 
        return true;
    }
}