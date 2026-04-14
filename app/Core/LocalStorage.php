<?php

namespace App\Core;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Default StorageInterface implementation backed by Laravel's `public` disk.
 * Modules depending on core storage receive this by default; swap at bind-time.
 */
class LocalStorage implements StorageInterface
{
    public function store(UploadedFile $file, string $directory = 'uploads'): StorageResult
    {
        $path = $file->store($directory, 'public');

        return new StorageResult(
            path: $path,
            url: Storage::disk('public')->url($path),
            mime: $file->getMimeType() ?? 'application/octet-stream',
            size: $file->getSize(),
            originalName: $file->getClientOriginalName(),
        );
    }

    public function delete(string $path): bool
    {
        return Storage::disk('public')->delete($path);
    }

    public function url(string $path): string
    {
        return Storage::disk('public')->url($path);
    }
}
