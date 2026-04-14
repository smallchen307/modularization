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

    /**
     * Spec Ch.33.6 patterns — literal strings match as-is, wildcards via str_starts_with.
     */
    public const ALLOWED_MIME_PATTERNS = [
        'image/*',
        'application/pdf',
        'video/mp4',
        'text/csv',
        'text/plain',
        'application/vnd.openxmlformats-officedocument.*',
    ];

    public function __construct(
        private readonly StorageInterface $storage,
    ) {}

    public function handle(UploadedFile $file, ?int $uploadedBy = null): File
    {
        $this->guardUploadError($file);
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

        // SHA-256 stored in meta for deduplication (spec Ch.33.6).
        // Fail fast if hashing fails rather than silently writing false.
        $sha256 = hash_file('sha256', $file->getRealPath());
        if ($sha256 === false) {
            throw new DomainException(ErrorCodes::FILE_UPLOAD_ERROR, 'Hash computation failed', 500);
        }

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

        foreach (self::ALLOWED_MIME_PATTERNS as $pattern) {
            if (str_ends_with($pattern, '/*')) {
                $prefix = substr($pattern, 0, -1);
                if (str_starts_with($mime, $prefix)) {
                    return;
                }
            } elseif ($mime === $pattern) {
                return;
            }
        }

        throw new DomainException(
            ErrorCodes::FILE_TYPE_NOT_ALLOWED,
            "MIME type '{$mime}' is not allowed.",
            415
        );
    }

    private function guardUploadError(UploadedFile $file): void
    {
        $err = $file->getError();
        if ($err === UPLOAD_ERR_OK) {
            return;
        }

        // PHP-layer upload errors: map INI/FORM size to FILE_TOO_LARGE,
        // everything else to a generic FILE_UPLOAD_ERROR.
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            throw new DomainException(
                ErrorCodes::FILE_TOO_LARGE,
                'File exceeds PHP upload limit (upload_max_filesize / post_max_size)',
                413,
            );
        }

        throw new DomainException(
            ErrorCodes::FILE_UPLOAD_ERROR,
            'PHP upload error code '.$err,
            500,
        );
    }
}
