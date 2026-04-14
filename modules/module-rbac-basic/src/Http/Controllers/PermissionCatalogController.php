<?php

namespace Modules\Rbac\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\ModuleRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

/**
 * FR-RBAC-005: merge every installed module's declared permissions into a
 * single catalog. Built from ModuleRegistry so new modules auto-surface.
 */
class PermissionCatalogController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return ApiResponse::ok(['permissions' => self::list()]);
    }

    /**
     * @return array<int, array{key:string, module:string, resource:string, action:string}>
     */
    public static function list(): array
    {
        $registry = app(ModuleRegistry::class);
        $seen = [];

        foreach ($registry->all() as $module) {
            foreach ($module->permissions() as $key) {
                if (isset($seen[$key])) {
                    continue;
                }
                [$resource, $action] = array_pad(explode(':', $key, 2), 2, '');
                $seen[$key] = [
                    'key' => $key,
                    'module' => $module->code(),
                    'resource' => $resource,
                    'action' => $action,
                ];
            }
        }

        return array_values($seen);
    }
}
