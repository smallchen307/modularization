<?php

namespace Modules\Rbac\Services;

use App\Models\User;

/**
 * Single source of truth for 'does user have permission X' checks.
 * Used by the wildcard Gate::before hook and the explicit can:* middleware.
 */
class PermissionChecker
{
    public static function userHas(mixed $user, string $key): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if (! str_contains($key, ':')) {
            return false;
        }

        if (! method_exists($user, 'hasPermission')) {
            return false;
        }

        $keys = $user->permissionKeys();

        // Super-admin carries the '*' wildcard.
        if (in_array('*', $keys, true)) {
            return true;
        }

        return in_array($key, $keys, true);
    }
}
