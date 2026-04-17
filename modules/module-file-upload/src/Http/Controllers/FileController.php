<?php

namespace Modules\File\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\StorageInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\File\Actions\DeleteFile;
use Modules\File\Actions\UploadFile;
use Modules\File\Http\Requests\UploadFileRequest;
use Modules\File\Models\File;

class FileController extends Controller
{
    public function __construct(
        private readonly StorageInterface $storage,
    ) {}

    public function index(): JsonResponse
    {
        $files = File::orderByDesc('id')->limit(200)->get();

        return ApiResponse::ok(['items' => $files->map(fn ($f) => $this->formatFile($f))]);
    }

    public function store(UploadFileRequest $request): JsonResponse
    {
        $action = new UploadFile($this->storage);
        $file   = $action->handle(
            $request->file('file'),
            $request->user()?->id
        );

        return ApiResponse::ok($this->formatFile($file));
    }

    public function show(int $id): JsonResponse
    {
        $file = File::find($id);

        if ($file === null) {
            throw new DomainException(
                ErrorCodes::RESOURCE_NOT_FOUND,
                "File {$id} not found.",
                404
            );
        }

        return ApiResponse::ok($this->formatFile($file));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $file = File::find($id);
        if ($file === null) {
            throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, "File {$id} not found.", 404);
        }

        // Authorization: uploader OR anyone with files:delete permission.
        $actor = $request->user();
        $isUploader = $actor && $actor->id === $file->uploaded_by;
        $canDelete = $actor && method_exists($actor, 'hasPermission') && $actor->hasPermission('files:delete');

        if (! $isUploader && ! $canDelete) {
            throw new DomainException(ErrorCodes::FORBIDDEN, '無權刪除此檔案', 403);
        }

        $action = new DeleteFile($this->storage);
        $action->handle($id);

        return ApiResponse::ok(['status' => 'deleted']);
    }

    private function formatFile(File $file): array
    {
        return [
            'id'            => $file->id,
            'url'           => $file->url,
            'mime'          => $file->mime,
            'size'          => $file->size,
            'original_name' => $file->original_name,
            'meta'          => $file->meta ?? [],
        ];
    }
}
