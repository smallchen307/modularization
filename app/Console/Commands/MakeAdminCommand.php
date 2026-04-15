<?php

namespace App\Console\Commands;

use App\Core\ModuleRegistry;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Modules\Rbac\Models\Role;

/**
 * Creates (or upgrades) an admin user with every permission declared by
 * installed modules. Run this right after `php artisan migrate` on a newly
 * assembled project so /admin/* doesn't 403 every navigation.
 *
 *   php artisan auth:make-admin admin@example.com password
 *   php artisan auth:make-admin admin@example.com           # prompts for password
 *   php artisan auth:make-admin                             # prompts for both
 */
class MakeAdminCommand extends Command
{
    protected $signature = 'auth:make-admin
        {email? : Admin email}
        {password? : Admin password (min 8 chars)}
        {--role-slug=super_admin : Role slug to use/create}
        {--role-name=Super Admin : Role display name}';

    protected $description = 'Create or upgrade a super-admin user bound to every permission declared by installed modules.';

    public function handle(ModuleRegistry $registry): int
    {
        if (! class_exists(Role::class)) {
            $this->error('Role model not found — is module-rbac-basic installed?');

            return self::FAILURE;
        }

        $email = $this->argument('email') ?: $this->ask('Admin email', 'admin@example.com');
        $password = $this->argument('password') ?: $this->secret('Admin password (min 8 chars)') ?: 'password';

        if (strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        // 1. user
        $user = User::firstOrNew(['email' => $email]);
        $user->name = $user->name ?: 'Admin';
        $user->password = Hash::make($password);
        $user->save();
        $this->info("user #{$user->id} ← {$email}");

        // 2. role
        $role = Role::firstOrCreate(
            ['slug' => $this->option('role-slug')],
            ['name' => $this->option('role-name')],
        );
        $this->info("role #{$role->id} ← {$role->slug}");

        // 3. permissions: union of every installed module's module.json permissions[]
        $permKeys = [];
        foreach ($registry->all() as $module) {
            foreach ($module->permissions() as $perm) {
                $permKeys[$perm] = true;
            }
        }
        $permKeys = array_keys($permKeys);
        sort($permKeys);

        // Also include crud-pages auto-derived permissions (view/create/update/delete/export)
        // for every resource — those aren't in module.json but are enforced at runtime.
        if (class_exists(\Modules\Crud\ResourceRegistry::class)) {
            foreach (\Modules\Crud\ResourceRegistry::derivedPermissions() as $perm) {
                if (! in_array($perm, $permKeys, true)) {
                    $permKeys[] = $perm;
                }
            }
        }

        foreach ($permKeys as $perm) {
            $role->permissions()->firstOrCreate(['permission_key' => $perm]);
        }
        $this->info('permissions attached: '.count($permKeys));

        // 4. bind
        $user->roles()->syncWithoutDetaching([$role->id]);
        $user->refresh();

        $this->newLine();
        $this->info("✅ {$email} is now {$role->slug} with ".$user->roles()->first()->permissions()->count().' permissions.');
        $this->line('   Login: /login  (or /admin/login)');
        $this->line('   Then visit: /_modules  to see every clickable admin entry.');

        return self::SUCCESS;
    }
}
