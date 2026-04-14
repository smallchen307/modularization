<?php

namespace Modules\Rbac\Traits;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Rbac\Models\Role;

/**
 * Mixed into App\Models\User so auth users gain role relationship without
 * the base User model depending on this module (rbac is optional-upstream
 * from the auth module's perspective).
 */
trait HasRoles
{
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }

    /** @return array<int, string> */
    public function permissionKeys(): array
    {
        return $this->roles()
            ->with('permissions')
            ->get()
            ->flatMap(fn (Role $r) => $r->permissionKeys())
            ->unique()
            ->values()
            ->all();
    }

    public function hasPermission(string $key): bool
    {
        return in_array($key, $this->permissionKeys(), true);
    }

    public function hasRole(string $slug): bool
    {
        return $this->roles()->where('slug', $slug)->exists();
    }
}
