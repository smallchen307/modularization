<?php

namespace Modules\Rbac\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Rbac\Models\Role;

/**
 * Seeds the canonical roles from Ch.25.3.
 * super_admin automatically gets everything via PermissionChecker fallback.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['slug' => 'super_admin', 'name' => '超級管理員', 'is_system' => true, 'permissions' => ['*']],
            ['slug' => 'admin', 'name' => '一般管理員', 'is_system' => true, 'permissions' => [
                'roles:view', 'users:view', 'users:update',
                'orders:view', 'bookings:view', 'invoices:view',
                'dashboard:view', 'audit_log:view', 'settings:view',
            ]],
            ['slug' => 'member', 'name' => '一般會員', 'is_system' => true, 'permissions' => []],
        ];

        foreach ($roles as $data) {
            $role = Role::updateOrCreate(
                ['slug' => $data['slug']],
                ['name' => $data['name'], 'is_system' => $data['is_system']],
            );

            foreach ($data['permissions'] as $key) {
                $role->permissions()->updateOrCreate(
                    ['permission_key' => $key],
                    [],
                );
            }
        }
    }
}
