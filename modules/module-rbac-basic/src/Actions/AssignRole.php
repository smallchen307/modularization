<?php

namespace Modules\Rbac\Actions;

use App\Core\EventBus;
use App\Models\User;
use Modules\Rbac\Models\Role;

class AssignRole
{
    public function handle(User $user, Role $role): void
    {
        $user->roles()->syncWithoutDetaching([$role->id]);

        EventBus::emit('user.role_assigned', [
            'user_id' => $user->id,
            'role_id' => $role->id,
            'role_slug' => $role->slug,
        ]);
    }
}
