<?php

namespace Demos\DemoHAdminOps\Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\MessageLog\Models\MessageLog;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

/**
 * Demo H (spec Ch.14.8): Admin Ops — audit-log + message-log read-only admin panels.
 * DoD: 管理員可查 message log + audit log, 無權限使用者被擋。
 */
class DemoHE2ETest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_and_message_log_admin_panels_authorized(): void
    {
        MessageLog::create([
            'channel' => 'email',
            'recipient' => 'ops@example.com',
            'subject' => 'x',
            'payload' => [],
            'status' => 'sent',
        ]);

        Sanctum::actingAs($this->userWith(['audit_log:view', 'messages:view']));

        $this->getJson('/admin/audit-log')->assertOk();
        $this->getJson('/admin/message-log')->assertOk();
    }

    public function test_admin_panels_reject_unpermitted(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/admin/audit-log')->assertStatus(403);
        $this->getJson('/admin/message-log')->assertStatus(403);
    }

    private function userWith(array $perms): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Ops', 'slug' => 'ops_'.uniqid()]);
        foreach ($perms as $p) {
            $role->permissions()->create(['permission_key' => $p]);
        }
        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
