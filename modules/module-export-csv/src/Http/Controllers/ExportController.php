<?php

namespace Modules\Export\Http\Controllers;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Crud\ResourceRegistry;
use Modules\Export\Actions\ExportCsv;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    /**
     * FR-EXPORT-002: GET /admin/{resourceKey}/export
     * Requires auth:sanctum (enforced in route) + <resourceKey>:export gate check.
     */
    public function export(Request $request, string $resourceKey): StreamedResponse
    {
        $manifest = ResourceRegistry::get($resourceKey);

        if ($manifest === null) {
            throw new DomainException(
                ErrorCodes::RESOURCE_NOT_FOUND,
                "Resource '{$resourceKey}' is not registered.",
                404
            );
        }

        // FR-EXPORT-002 / Ch.25.1: export permission derived from resourceKey
        $user       = $request->user();
        $permission = "{$resourceKey}:export";

        if (! $user || ! $user->can($permission)) {
            throw new DomainException(ErrorCodes::FORBIDDEN, "無 {$permission} 權限", 403);
        }

        $action = new ExportCsv;

        return $action->handle($manifest, $request);
    }
}
