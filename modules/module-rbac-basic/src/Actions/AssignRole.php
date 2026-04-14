<?php

namespace Modules\Rbac\Actions;

use App\Core\EventBus;
use App\Models\User;
use Modules\Rbac\Models\Role;

class AssignRole
{
    /** @return bool true when a new pivot row was inserted; false if the role was already assigned. */
    public function handle(User $user, Role $role): bool
    {
        $result = $user->roles()->syncWithoutDetaching([$role->id]);

        $attached = ! empty($result['attached']);

        if ($attached) {
            EventBus::emit('user.role_assigned', [
                'user_id' => $user->id,
                'role_id' => $role->id,
                'role_slug' => $role->slug,
            ]);
        }

        return $attached;
    }
}
