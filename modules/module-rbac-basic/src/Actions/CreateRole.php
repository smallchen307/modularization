<?php

namespace Modules\Rbac\Actions;

use App\Core\EventBus;
use Illuminate\Support\Facades\DB;
use Modules\Rbac\Models\Role;

class CreateRole
{
    /**
     * @param  array{name:string, slug:string, description?:?string, permissions?:array<int,string>, is_system?:bool}  $input
     */
    public function handle(array $input): Role
    {
        return DB::transaction(function () use ($input) {
            $role = Role::create([
                'name' => $input['name'],
                'slug' => $input['slug'],
                'description' => $input['description'] ?? null,
                'is_system' => $input['is_system'] ?? false,
            ]);

            foreach ($input['permissions'] ?? [] as $key) {
                $role->permissions()->create(['permission_key' => $key]);
            }

            EventBus::emit('role.created', [
                'role_id' => $role->id,
                'slug' => $role->slug,
                'permissions' => $role->permissionKeys(),
            ]);

            return $role;
        });
    }
}
