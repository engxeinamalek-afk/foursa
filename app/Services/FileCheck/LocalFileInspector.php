<?php

namespace App\Services\FileCheck;

use Illuminate\Http\UploadedFile;

class LocalFileInspector implements FileInspectorInterface
{
    public function inspect(UploadedFile $file): bool
    {
        if (! $file->isValid() || $file->getSize() <= 0) {
            return false;
        }

        $content = @file_get_contents($file->getRealPath());
        if ($content === false || str_contains($content, '<?php')) {
            return false;
        }
         // 1. رفض الملفات التنفيذية (Windows EXE/DLL) التي تبدأ بتوقيع MZ
        if (str_starts_with($content, 'MZ')) {
            return false;
        }

        return true;
    }
}
