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

        $this->storage->delete($file->path);

        $fileId      = $file->id;
        $uploadedBy  = $file->uploaded_by;

        $file->delete();

        EventBus::emit('file.deleted', [
            'file_id'     => $fileId,
            'uploaded_by' => $uploadedBy,
        ]);
    }
}
