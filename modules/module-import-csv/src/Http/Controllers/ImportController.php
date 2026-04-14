<?php

namespace Modules\Import\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Crud\ResourceManifest;
use Modules\Crud\ResourceRegistry;
use Modules\Import\Actions\ConfirmImport;
use Modules\Import\Actions\PreviewImport;
use Modules\Import\Models\ImportJob;
use Modules\Import\Services\CsvParser;

class ImportController extends Controller
{
    /**
     * FR-IMPORT-002: POST /admin/{resourceKey}/import/preview
     * Requires auth:sanctum + imports:create permission.
     * Parses the uploaded CSV and returns column mapping + validation preview.
     * No data is persisted.
     */
    public function preview(Request $request, string $resourceKey): JsonResponse
    {
        $this->requirePermission($request, 'imports:create');

        $manifest = $this->resolveManifest($resourceKey);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:20480'],
        ]);

        $filePath = $request->file('file')->getRealPath();

        $action = new PreviewImport(new CsvParser);
        $result = $action->handle($manifest, $filePath);

        return ApiResponse::ok($result);
    }

    /**
     * FR-IMPORT-003: POST /admin/{resourceKey}/import/confirm
     * Requires auth:sanctum + imports:create permission.
     * Executes the import synchronously and returns the ImportJob record.
     */
    public function confirm(Request $request, string $resourceKey): JsonResponse
    {
        $this->requirePermission($request, 'imports:create');

        $manifest = $this->resolveManifest($resourceKey);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:20480'],
        ]);

        $filePath   = $request->file('file')->getRealPath();
        $importedBy = $request->user()?->id;

        $action = new ConfirmImport(new CsvParser);
        $job    = $action->handle($manifest, $filePath, $importedBy);

        return ApiResponse::ok($job->toArray());
    }

    /**
     * GET /admin/imports/{jobId}
     * Requires auth:sanctum + imports:view permission.
     * Returns full ImportJob detail including errors.
     */
    public function show(Request $request, int $jobId): JsonResponse
    {
        $this->requirePermission($request, 'imports:view');

        $job = ImportJob::find($jobId);

        if ($job === null) {
            throw new DomainException(
                ErrorCodes::RESOURCE_NOT_FOUND,
                "ImportJob #{$jobId} not found.",
                404
            );
        }

        return ApiResponse::ok($job->toArray());
    }

    /**
     * Resolve ResourceManifest or throw 404 RESOURCE_NOT_FOUND.
     */
    private function resolveManifest(string $resourceKey): ResourceManifest
    {
        $manifest = ResourceRegistry::get($resourceKey);

        if ($manifest === null) {
            throw new DomainException(
                ErrorCodes::RESOURCE_NOT_FOUND,
                "Resource '{$resourceKey}' is not registered.",
                404
            );
        }

        return $manifest;
    }

    /**
     * Verify the authenticated user has the given permission key.
     */
    private function requirePermission(Request $request, string $permission): void
    {
        $user = $request->user();

        if (! $user || ! $user->can($permission)) {
            throw new DomainException(
                ErrorCodes::FORBIDDEN,
                "無 {$permission} 權限",
                403
            );
        }
    }
}
