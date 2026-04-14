<?php

namespace Modules\File\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use App\Core\StorageInterface;
use Modules\File\Models\File;

class DeleteFile
{
    public function __construct(
        private readonly StorageInterface $storage,
    ) {}

    public function handle(int $id): void
    {
        $file = File::find($id);

        if ($file === null) {
            throw new DomainException(
                ErrorCodes::RESOURCE_NOT_FOUND,
                "File {$id} not found.",
                404
            );
        }

        try {
            $storageRemoved = $this->storage->delete($file->path);
        } catch (\Throwable $e) {
            throw new DomainException(
                ErrorCodes::FILE_UPLOAD_ERROR,
                'Storage delete failed: '.$e->getMessage(),
                500,
            );
        }

        // Storage driver returned false — abort; do NOT drop the DB row or emit.
        if ($storageRemoved === false) {
            throw new DomainException(
                ErrorCodes::FILE_UPLOAD_ERROR,
                'Storage failed to delete the underlying object',
                500,
            );
        }

        $fileId = $file->id;
        $uploadedBy = $file->uploaded_by;

        $file->delete();

        EventBus::emit('file.deleted', [
            'file_id' => $fileId,
            'uploaded_by' => $uploadedBy,
        ]);
    }
}
