<?php

namespace Modules\Rbac\Actions;

use App\Core\EventBus;
use App\Models\User;
use Modules\Rbac\Models\Role;

class RevokeRole
{
    /** @return bool true when a pivot row was removed; false if the role was not assigned. */
    public function handle(User $user, Role $role): bool
    {
        $removed = $user->roles()->detach($role->id);

        if ($removed > 0) {
            EventBus::emit('user.role_revoked', [
                'user_id' => $user->id,
                'role_id' => $role->id,
                'role_slug' => $role->slug,
            ]);

            return true;
        }

        return false;
    }
}
