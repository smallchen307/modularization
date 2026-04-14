<?php

namespace Modules\Rbac\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Illuminate\Support\Facades\DB;
use Modules\Rbac\Models\Role;

class UpdateRole
{
    /**
     * @param  array{name?:string, description?:?string, permissions?:array<int,string>}  $input
     */
    public function handle(Role $role, array $input): Role
    {
        if ($role->is_system && array_key_exists('permissions', $input)) {
            // System roles: name/description can be edited; permission set is frozen
            // to prevent super_admin being neutered by mistake.
            unset($input['permissions']);
        }

        return DB::transaction(function () use ($role, $input) {
            $role->fill(array_intersect_key($input, array_flip(['name', 'description'])));
            $role->save();

            if (array_key_exists('permissions', $input)) {
                $role->permissions()->delete();
                foreach ($input['permissions'] as $key) {
                    $role->permissions()->create(['permission_key' => $key]);
                }
            }

            EventBus::emit('role.updated', [
                'role_id' => $role->id,
                'slug' => $role->slug,
                'permissions' => $role->permissionKeys(),
            ]);

            return $role->fresh();
        });
    }

    public static function assertDeletable(Role $role): void
    {
        if ($role->is_system) {
            throw new DomainException(ErrorCodes::CONFLICT, '系統角色不可刪除', 409);
        }
    }
}
