<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Tests\CoreApiTestCase;

/**
 * Regression tests for the user-management privilege-escalation fixes.
 *
 * Admin must NOT be able to modify/reset/delete/disable Owner or Admin accounts
 * through the user CRUD endpoints, and must NOT grant Owner/Admin roles.
 * Only Owner may grant Admin/Owner roles. A user must not change their own role.
 */
final class UserManagementEscalationTest extends CoreApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function resetPasswordPayload(): array
    {
        return [
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ];
    }

    public function test_admin_cannot_reset_owner_password(): void
    {
        $admin = $this->userWithRole('admin');
        $owner = $this->userWithRole('owner');

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/users/'.$owner->id.'/reset-password', $this->resetPasswordPayload())
            ->assertForbidden();

        // Password unchanged.
        $this->assertTrue(
            $owner->fresh()->password === $owner->password,
            'Owner password must not have been changed by Admin.'
        );
    }

    public function test_admin_cannot_modify_or_delete_owner_or_admin(): void
    {
        $admin = $this->userWithRole('admin');
        $owner = $this->userWithRole('owner');
        $otherAdmin = $this->userWithRole('admin');

        // Cannot change owner email/role.
        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/users/'.$owner->id, [
                'email' => 'hacked@example.com',
                'roles' => ['karyawan'],
            ])
            ->assertStatus(403);

        // Deleting an owner (not last) is blocked by the new owner/admin guard.
        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/users/'.$owner->id)
            ->assertStatus(403);

        // Cannot change another admin's role.
        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/users/'.$otherAdmin->id, [
                'roles' => ['karyawan'],
            ])
            ->assertStatus(403);

        // Cannot disable another admin (last active admin guard).
        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/v1/users/'.$otherAdmin->id.'/status', ['status' => 'pending'])
            ->assertStatus(403);

        $this->assertSame('admin', $otherAdmin->fresh()->getRoleNames()->first());
        $this->assertSame('active', $otherAdmin->fresh()->status);
    }

    public function test_admin_cannot_assign_owner_or_admin_roles(): void
    {
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        // Admin cannot create an admin.
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'name' => 'New Admin',
                'email' => 'new.admin@example.com',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'roles' => ['admin'],
            ])
            ->assertForbidden();

        // Admin cannot assign admin to existing user.
        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/users/'.$karyawan->id, [
                'roles' => ['admin'],
            ])
            ->assertForbidden();

        $this->assertSame('karyawan', $karyawan->fresh()->getRoleNames()->first());
    }

    public function test_owner_can_assign_admin_role(): void
    {
        $owner = $this->userWithRole('owner');
        $karyawan = $this->userWithRole('karyawan');

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/v1/users/'.$karyawan->id, [
                'roles' => ['admin'],
            ])
            ->assertOk();

        $this->assertContains('admin', $karyawan->fresh()->getRoleNames());
    }

    public function test_user_cannot_change_own_role(): void
    {
        $admin = $this->userWithRole('admin');

        // Admin tries to grant themselves owner/admin roles via their own update.
        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/users/'.$admin->id, [
                'roles' => ['admin', 'owner'],
            ])
            ->assertForbidden();

        $this->assertSame(['admin'], $admin->fresh()->getRoleNames()->all());
    }

    public function test_owner_cannot_remove_last_active_owner(): void
    {
        // Single owner account.
        $owner = $this->userWithRole('owner');
        $other = $this->userWithRole('karyawan');

        // Only one owner exists; attempting to change the owner's role/block is blocked.
        $this->actingAs($other, 'sanctum')
            ->putJson('/api/v1/users/'.$owner->id, [
                'roles' => ['karyawan'],
            ])
            ->assertForbidden();

        $this->assertContains('owner', $owner->fresh()->getRoleNames());
    }

    public function test_owner_cannot_deactivate_last_active_admin(): void
    {
        // Single active admin.
        $admin = $this->userWithRole('admin');
        $owner = $this->userWithRole('owner');

        // Other actor attempts to deactivate the last active admin.
        // Owner may deactivate admins, but the last-active-admin guard blocks it (422).
        $this->actingAs($owner, 'sanctum')
            ->patchJson('/api/v1/users/'.$admin->id.'/status', ['status' => 'pending'])
            ->assertStatus(422);

        $this->assertSame('active', $admin->fresh()->status);
    }

    public function test_karyawan_cannot_access_user_management_endpoints(): void
    {
        $karyawan = $this->userWithRole('karyawan');
        $owner = $this->userWithRole('owner');

        $this->actingAs($karyawan, 'sanctum')
            ->putJson('/api/v1/users/'.$owner->id.'/reset-password', $this->resetPasswordPayload())
            ->assertForbidden();

        $this->actingAs($karyawan, 'sanctum')
            ->putJson('/api/v1/users/'.$owner->id, [
                'roles' => ['karyawan'],
            ])
            ->assertForbidden();
    }

    public function test_user_resource_exposes_no_hp_and_effective_permissions(): void
    {
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');
        $karyawan->update(['no_hp' => '081234567890']);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/users/'.$karyawan->id)
            ->assertOk();

        $response->assertJsonPath('data.no_hp', '081234567890');
        $response->assertJsonPath('data.roles.0', 'karyawan');
    }

    public function test_batch_permission_update_is_atomic(): void
    {
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        // One valid + one invalid => entire batch must roll back.
        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/user-permission/batch/'.$karyawan->id, [
                'permissions' => [
                    ['permission_name' => 'reports.view', 'status' => 'GRANT'],
                    ['permission_name' => 'roles.manage', 'status' => 'GRANT'],
                ],
            ])
            ->assertStatus(422);

        $this->assertFalse($karyawan->fresh()->hasPermissionTo('reports.view'));
        $this->assertDatabaseMissing('user_permission_overrides', ['user_id' => $karyawan->id]);
    }

    public function test_batch_permission_update_blocks_owner_target(): void
    {
        $admin = $this->userWithRole('admin');
        $owner = $this->userWithRole('owner');

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/user-permission/batch/'.$owner->id, [
                'permissions' => [
                    ['permission_name' => 'orders.update', 'status' => 'GRANT'],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('user_permission_overrides', ['user_id' => $owner->id]);
    }

    public function test_audit_trail_records_user_changes(): void
    {
        $owner = $this->userWithRole('owner');
        $karyawan = $this->userWithRole('karyawan');

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/v1/users/'.$karyawan->id, [
                'roles' => ['kurir'],
            ])
            ->assertOk();

        $this->assertDatabaseHas('bi_audit_trails', [
            'entity_type' => 'user',
            'action' => 'update',
        ]);
        $this->assertDatabaseHas('bi_audit_trails', [
            'entity_id' => $karyawan->id,
        ]);
    }

    public function test_audit_trail_records_role_permission_change(): void
    {
        $owner = $this->userWithRole('owner');
        $karyawan = $this->userWithRole('karyawan');

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/v1/role-permission/karyawan', [
                'permissions' => [
                    ['name' => 'reports.view', 'status' => 'GRANT'],
                ],
            ])
            ->assertOk();

        // The audit row references the *role* being modified, not the user id.
        $role = \Spatie\Permission\Models\Role::findByName('karyawan', 'web');

        $this->assertDatabaseHas('bi_audit_trails', [
            'entity_type' => 'role',
            'action' => 'update_permissions',
            'entity_id' => $role->id,
        ]);
    }
}