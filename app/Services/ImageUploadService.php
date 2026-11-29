<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ImageUploadService
{
    public function upload(UploadedFile $file, string $folder): string
    {
        $directory = trim(env('R2_FOLDER', 'local'), '/')
            . '/' . trim($folder, '/');

        return Storage::disk('r2')->putFile($directory, $file);
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('r2')->delete($path);
        }
    }

    public function url(?string $path): ?string
    {
        return $path
            ? Storage::disk('r2')->url($path)
            : null;
    }
}
