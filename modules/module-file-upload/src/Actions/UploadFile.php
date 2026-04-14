<?php

namespace Modules\File\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use App\Core\StorageInterface;
use Illuminate\Http\UploadedFile;
use Modules\File\Models\File;

class UploadFile
{
    // Default 10 MB per spec Ch.27.3
    public const MAX_SIZE_BYTES = 10 * 1024 * 1024;

    public const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'application/pdf',
        'text/csv',
        'text/plain',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    public function __construct(
        private readonly StorageInterface $storage,
    ) {}

    public function handle(UploadedFile $file, ?int $uploadedBy = null): File
    {
        $this->guardSize($file);
        $this->guardMime($file);

        try {
            $result = $this->storage->store($file, 'uploads');
        } catch (\Throwable $e) {
            throw new DomainException(
                ErrorCodes::FILE_UPLOAD_ERROR,
                'Storage write failed: '.$e->getMessage(),
                500
            );
        }

        // SHA-256 stored in meta for deduplication (spec Ch.33.6)
        $sha256 = hash_file('sha256', $file->getRealPath());

        $record = File::create([
            'path'          => $result->path,
            'url'           => $result->url,
            'mime'          => $result->mime,
            'size'          => $result->size,
            'original_name' => $result->originalName,
            'meta'          => ['sha256' => $sha256],
            'uploaded_by'   => $uploadedBy,
        ]);

        EventBus::emit('file.uploaded', [
            'file_id'     => $record->id,
            'uploaded_by' => $uploadedBy,
        ]);

        return $record;
    }

    private function guardSize(UploadedFile $file): void
    {
        if ($file->getSize() > self::MAX_SIZE_BYTES) {
            throw new DomainException(
                ErrorCodes::FILE_TOO_LARGE,
                'File exceeds the maximum allowed size of '.self::MAX_SIZE_BYTES.' bytes.',
                413
            );
        }
    }

    private function guardMime(UploadedFile $file): void
    {
        $mime = $file->getMimeType() ?? '';
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new DomainException(
                ErrorCodes::FILE_TYPE_NOT_ALLOWED,
                "MIME type '{$mime}' is not allowed.",
                415
            );
        }
    }
}
