<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AdminManageablePermissions;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Tests\CoreApiTestCase;

/**
 * Regression tests for privilege-escalation protection on the V1
 * role-permission API. Admin may only manage a strict allowlist for
 * Karyawan/Kurir; changes are transactional and the permission cache is reset.
 */
final class RolePermissionEscalationTest extends CoreApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_only_manage_karyawan_and_kurir_roles(): void
    {
        $admin = $this->userWithRole('admin');

        foreach (['owner', 'admin'] as $roleName) {
            $this->actingAs($admin, 'sanctum')
                ->putJson('/api/v1/role-permission/'.$roleName, [
                    'permissions' => [['name' => 'orders.update', 'status' => 'GRANT']],
                ])
                ->assertStatus(404);
        }

        // owner/admin role permissions are untouched.
        $this->assertFalse(\Spatie\Permission\Models\Role::findByName('admin', 'web')->hasPermissionTo('orders.update'));
    }

    public function test_admin_cannot_target_owner_or_admin_users(): void
    {
        $admin = $this->userWithRole('admin');
        $owner = $this->userWithRole('owner');
        $otherAdmin = $this->userWithRole('admin');

        foreach ([$owner, $otherAdmin] as $target) {
            $this->actingAs($admin, 'sanctum')
                ->putJson('/api/v1/user-permission/'.$target->id, [
                    'permission_name' => 'orders.update', 'status' => 'GRANT',
                ])
                ->assertForbidden();

            $this->actingAs($admin, 'sanctum')
                ->getJson('/api/v1/user-permission/'.$target->id)
                ->assertForbidden();
        }

        $this->assertDatabaseMissing('user_permission_overrides', ['user_id' => $owner->id]);
        $this->assertDatabaseMissing('user_permission_overrides', ['user_id' => $otherAdmin->id]);
    }

    public function test_admin_cannot_modify_own_permissions(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/user-permission/'.$admin->id, [
                'permission_name' => 'orders.update', 'status' => 'GRANT',
            ])
            ->assertForbidden();

        // Admin cannot use user-override to gain admin powers.
        $this->assertFalse($admin->fresh()->hasPermissionTo('orders.update'));
        $this->assertDatabaseMissing('user_permission_overrides', ['user_id' => $admin->id]);
    }

    public function test_admin_cannot_grant_sensitive_permissions_outside_allowlist(): void
    {
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        $sensitive = [
            'roles.manage', 'settings.manage', 'users.approve', 'users.delete',
            'users.view', 'users.create', 'users.update', 'finance.manage',
            'finance.view', 'orders.delete',
            'bi.refunds.approve', 'bi.refunds.pay', 'bi.expenses.manage',
            'bi.finance.budget.manage', 'bi.orders.manage', 'bi.audit.view',
            'bi.void.manage', 'bi.export',
        ];

        foreach ($sensitive as $permission) {
            $this->actingAs($admin, 'sanctum')
                ->putJson('/api/v1/user-permission/'.$karyawan->id, [
                    'permission_name' => $permission, 'status' => 'GRANT',
                ])
                ->assertStatus(422, "permission {$permission} should be rejected");

            $this->assertDatabaseMissing('user_permission_overrides', [
                'user_id' => $karyawan->id, 'permission_name' => $permission,
            ]);
            // Permission may not exist at all; only assert no override was created.
            $this->assertDatabaseMissing('user_permission_overrides', ['user_id' => $karyawan->id, 'permission_name' => $permission, 'status' => 'GRANT']);
        }
    }

    public function test_karyawan_and_kurir_cannot_gain_administration_or_finance_owner_access_via_override(): void
    {
        $admin = $this->userWithRole('admin');

        foreach (['karyawan', 'kurir'] as $role) {
            $target = $this->userWithRole($role);

            foreach (['roles.manage', 'settings.manage', 'users.approve', 'users.delete', 'finance.manage', 'bi.refunds.approve', 'bi.expenses.manage', 'bi.finance.budget.manage'] as $permission) {
                $this->actingAs($admin, 'sanctum')
                    ->putJson('/api/v1/user-permission/'.$target->id, [
                        'permission_name' => $permission, 'status' => 'GRANT',
                    ])
                    ->assertStatus(422);

                $this->assertFalse($target->fresh()->hasPermissionTo($permission));
            }

            // Even allowlisted grants cannot make a Kurir/Karyawan an Admin/Owner.
            $this->assertSame([$role], $target->fresh()->getRoleNames()->all());
        }
    }

    public function test_only_allowlisted_permissions_are_manageable(): void
    {
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        foreach (AdminManageablePermissions::ALL as $permission) {
            $this->actingAs($admin, 'sanctum')
                ->putJson('/api/v1/user-permission/'.$karyawan->id, [
                    'permission_name' => $permission, 'status' => 'GRANT',
                ])
                ->assertOk("allowlisted {$permission} should be grantable");
        }

        // Allowlisted permission names must correspond to real permissions.
        $allPermissionNames = \Spatie\Permission\Models\Permission::query()->where('guard_name', 'web')->pluck('name')->all();
        foreach (AdminManageablePermissions::ALL as $permission) {
            $this->assertContains($permission, $allPermissionNames, "allowlisted permission {$permission} does not exist");
        }
    }

    public function test_permission_changes_are_transactional(): void
    {
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        // Batch contains one valid + one invalid; whole request must roll back.
        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/role-permission/karyawan', [
                'permissions' => [
                    ['name' => 'reports.view', 'status' => 'GRANT'],
                    ['name' => 'roles.manage', 'status' => 'GRANT'],
                ],
            ])
            ->assertStatus(422);

        $this->assertFalse($karyawan->fresh()->hasPermissionTo('reports.view'));
        $this->assertFalse($karyawan->fresh()->hasPermissionTo('roles.manage'));
    }

    public function test_permission_cache_is_refreshed_after_change(): void
    {
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        // Prime the permission cache for karyawan.
        $this->assertFalse($karyawan->fresh()->hasPermissionTo('reports.view'));

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/role-permission/karyawan', [
                'permissions' => [['name' => 'reports.view', 'status' => 'GRANT']],
            ])
            ->assertOk();

        // No manual cache clear by caller; controller reset it.
        $this->assertTrue($karyawan->fresh()->hasPermissionTo('reports.view'));
    }

    public function test_non_admin_cannot_use_permission_endpoints(): void
    {
        $karyawan = $this->userWithRole('karyawan');
        $kurir = $this->userWithRole('kurir');
        $target = $this->userWithRole('karyawan');

        // Karyawan/Kurir have no management rights at all.
        foreach ([$karyawan, $kurir] as $actor) {
            $this->actingAs($actor, 'sanctum')
                ->putJson('/api/v1/role-permission/karyawan', [
                    'permissions' => [['name' => 'orders.update', 'status' => 'GRANT']],
                ])
                ->assertForbidden();

            $this->actingAs($actor, 'sanctum')
                ->putJson('/api/v1/user-permission/'.$target->id, [
                    'permission_name' => 'orders.update', 'status' => 'GRANT',
                ])
                ->assertForbidden();
        }

        // Owner has users.update but NOT roles.manage per final RBAC spec:
        // role-level permission management is Admin-only. Owner may still manage
        // user-level overrides for Karyawan/Kurir targets.
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/v1/role-permission/karyawan', [
                'permissions' => [['name' => 'orders.update', 'status' => 'GRANT']],
            ])
            ->assertForbidden();

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/v1/user-permission/'.$target->id, [
                'permission_name' => 'orders.update', 'status' => 'GRANT',
            ])
            ->assertOk();

        // Sensitive permission remains blocked for Owner via V1 (403 controller or
        // 422 validation, both forbidden).
        $response = $this->actingAs($owner, 'sanctum')
            ->putJson('/api/v1/user-permission/'.$target->id, [
                'permission_name' => 'users.approve', 'status' => 'GRANT',
            ]);
        $this->assertTrue(in_array($response->status(), [403, 422], true));
    }

    public function test_deny_and_inherit_do_not_escalate(): void
    {
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        // DENY on a sensitive permission name is rejected too (not just GRANT).
        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/user-permission/'.$karyawan->id, [
                'permission_name' => 'roles.manage', 'status' => 'DENY',
            ])
            ->assertStatus(422);

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/user-permission/'.$karyawan->id, [
                'permission_name' => 'roles.manage', 'status' => 'INHERIT',
            ])
            ->assertStatus(422);

        $this->assertDatabaseMissing('user_permission_overrides', ['user_id' => $karyawan->id]);
    }
}
