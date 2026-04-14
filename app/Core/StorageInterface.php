<?php

namespace App\Core;

use Illuminate\Http\UploadedFile;

/**
 * Storage abstraction per FR-FILE-004: module-file-upload must use this,
 * not bind to a specific vendor (S3, local, etc).
 */
interface StorageInterface
{
    /**
     * Store a file and return a public URL.
     */
    public function store(UploadedFile $file, string $directory = 'uploads'): StorageResult;

    public function delete(string $path): bool;

    public function url(string $path): string;
}
