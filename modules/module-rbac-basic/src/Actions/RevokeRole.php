<?php

namespace Modules\Rbac\Actions;

use App\Core\EventBus;
use App\Models\User;
use Modules\Rbac\Models\Role;

class RevokeRole
{
    public function handle(User $user, Role $role): void
    {
        $user->roles()->detach($role->id);

        EventBus::emit('user.role_revoked', [
            'user_id' => $user->id,
            'role_id' => $role->id,
            'role_slug' => $role->slug,
        ]);
    }
}
