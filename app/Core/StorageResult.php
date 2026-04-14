<?php

namespace App\Core;

readonly class StorageResult
{
    public function __construct(
        public string $path,
        public string $url,
        public string $mime,
        public int $size,
        public string $originalName,
    ) {}

    public function toArray(): array
    {
        return [
            'path' => $this->path,
            'url' => $this->url,
            'mime' => $this->mime,
            'size' => $this->size,
            'original_name' => $this->originalName,
        ];
    }
}
