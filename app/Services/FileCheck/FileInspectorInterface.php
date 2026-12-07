<?php

namespace App\Services\FileCheck;

use Illuminate\Http\UploadedFile;

interface FileInspectorInterface
{
    public function inspect(UploadedFile $file): bool;
}
