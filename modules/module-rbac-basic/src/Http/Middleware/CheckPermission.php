<?php

namespace Modules\Rbac\Http\Middleware;

use App\Core\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Modules\Rbac\Services\PermissionChecker;

/**
 * Usage: Route::get('/admin/customers', ...)->middleware('rbac:customers:view');
 *
 * FR-RBAC-007 also allows `can:<permission>` via Laravel's built-in middleware
 * because RbacServiceProvider's Gate::before wildcard delegates to the same
 * PermissionChecker.
 */
class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = $request->user();

        if (! $user) {
            return ApiResponse::error('TOKEN_EXPIRED', '需登入', 401);
        }

        if (! PermissionChecker::userHas($user, $permission)) {
            return ApiResponse::error('FORBIDDEN', '權限不足', 403);
        }

        return $next($request);
    }
}
