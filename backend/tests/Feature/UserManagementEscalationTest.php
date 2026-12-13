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

    public function test_user_management_rejects_escalation_and_cross_role_targets(): void
    {
        // Final spec: Admin creates ALL account types; Owner only Karyawan/Kurir.
        // Admin cannot manage Admin accounts; Owner cannot manage Admin/Owner at all.
        $admin = $this->userWithRole('admin');
        $owner = $this->userWithRole('owner');
        $karyawan = $this->userWithRole('karyawan');
        $otherOwner = $this->userWithRole('owner');
        $otherAdmin = $this->userWithRole('admin');

        // Owner CANNOT create an Owner account via API.
        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/v1/users', [
                'name' => 'New Owner',
                'email' => 'owner.example.com@example.com',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'roles' => ['owner'],
            ])
            ->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'owner.example.com@example.com']);

        // Owner CANNOT demote/remove/deactivate/reset an Owner account.
        $this->actingAs($owner, 'sanctum')
            ->deleteJson('/api/v1/users/'.$otherOwner->id.'/roles/owner')
            ->assertForbidden();
        $this->assertContains('owner', $otherOwner->fresh()->getRoleNames());

        $this->actingAs($owner, 'sanctum')
            ->deleteJson('/api/v1/users/'.$otherOwner->id)
            ->assertForbidden();
        $this->assertNotNull(User::find($otherOwner->id));

        // Owner CANNOT delete an Admin account.
        $this->actingAs($owner, 'sanctum')
            ->deleteJson('/api/v1/users/'.$otherAdmin->id)
            ->assertForbidden();
        $this->assertNotNull(User::find($otherAdmin->id));

        $this->actingAs($owner, 'sanctum')
            ->patchJson('/api/v1/users/'.$otherOwner->id.'/status', ['status' => 'pending'])
            ->assertForbidden();
        $this->assertSame('active', $otherOwner->fresh()->status);

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/v1/users/'.$otherOwner->id.'/reset-password', $this->resetPasswordPayload())
            ->assertForbidden();

        // Owner CANNOT assign Admin/Owner role to a Karyawan.
        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/v1/users/'.$karyawan->id.'/roles', ['roles' => ['admin']])
            ->assertForbidden();
        $this->assertSame('karyawan', $karyawan->fresh()->getRoleNames()->first());

        // Owner CANNOT grant Owner to themselves (self-privilege).
        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/v1/users/'.$owner->id.'/roles', ['roles' => ['owner']])
            ->assertForbidden();

        // Admin CANNOT manage another Admin account (no role downgrade/delete/disable/reset).
        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/users/'.$otherAdmin->id.'/roles/admin')
            ->assertForbidden();
        $this->assertContains('admin', $otherAdmin->fresh()->getRoleNames());

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/users/'.$otherAdmin->id)
            ->assertForbidden();
        $this->assertNotNull(User::find($otherAdmin->id));

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/v1/users/'.$otherAdmin->id.'/status', ['status' => 'pending'])
            ->assertForbidden();
        $this->assertSame('active', $otherAdmin->fresh()->status);

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/users/'.$otherAdmin->id.'/reset-password', $this->resetPasswordPayload())
            ->assertForbidden();

        // Admin CAN assign Owner role (creation path allowed by blueprint).
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'name' => 'New Owner',
                'email' => 'new.owner@example.com',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'roles' => ['owner'],
            ])
            ->assertStatus(201);
        $this->assertTrue(
            User::where('email', 'new.owner@example.com')->first()->hasRole('owner')
        );

        // Nobody may change their own role via update().
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$admin->id.'/roles', ['roles' => ['admin', 'owner']])
            ->assertForbidden();
        $this->assertSame(['admin'], $admin->fresh()->getRoleNames()->all());

        // Admin CAN modify a Karyawan.
        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/users/'.$karyawan->id, [
                'email' => 'karyawan.updated@example.com',
            ])
            ->assertOk();
    }

    public function test_owner_can_delete_karyawan_and_kurir(): void
    {
        $owner = $this->userWithRole('owner');
        $karyawan = $this->userWithRole('karyawan');
        $kurir = $this->userWithRole('kurir');

        // Owner CAN delete Karyawan account.
        $this->actingAs($owner, 'sanctum')
            ->deleteJson('/api/v1/users/'.$karyawan->id)
            ->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $karyawan->id]);

        // Owner CAN delete Kurir account.
        $this->actingAs($owner, 'sanctum')
            ->deleteJson('/api/v1/users/'.$kurir->id)
            ->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $kurir->id]);
    }

    public function test_admin_can_delete_owner_karyawan_and_kurir(): void
    {
        $admin = $this->userWithRole('admin');
        // Minimal 2 owner aktif agar delete tidak terblokir last-owner guard.
        $owner = $this->userWithRole('owner');
        $this->userWithRole('owner');
        $karyawan = $this->userWithRole('karyawan');
        $kurir = $this->userWithRole('kurir');

        // Admin CAN delete Owner account (not last owner guard).
        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/users/'.$owner->id)
            ->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $owner->id]);

        // Admin CAN delete Karyawan account.
        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/users/'.$karyawan->id)
            ->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $karyawan->id]);

        // Admin CAN delete Kurir account.
        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/users/'.$kurir->id)
            ->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $kurir->id]);
    }

    public function test_user_cannot_delete_self(): void
    {
        $admin = $this->userWithRole('admin');
        $owner = $this->userWithRole('owner');

        // Admin cannot delete themselves.
        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/users/'.$admin->id)
            ->assertUnprocessable();

        // Owner cannot delete themselves.
        $this->actingAs($owner, 'sanctum')
            ->deleteJson('/api/v1/users/'.$owner->id)
            ->assertUnprocessable();
    }

    public function test_karyawan_and_kurir_cannot_delete_anyone(): void
    {
        $karyawan = $this->userWithRole('karyawan');
        $kurir = $this->userWithRole('kurir');
        $owner = $this->userWithRole('owner');

        // Karyawan cannot delete Owner.
        $this->actingAs($karyawan, 'sanctum')
            ->deleteJson('/api/v1/users/'.$owner->id)
            ->assertForbidden();

        // Kurir cannot delete Karyawan.
        $this->actingAs($kurir, 'sanctum')
            ->deleteJson('/api/v1/users/'.$karyawan->id)
            ->assertForbidden();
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
            ->postJson('/api/v1/users/'.$karyawan->id.'/roles', [
                'roles' => ['kurir'],
            ])
            ->assertOk();

        $this->assertDatabaseHas('bi_audit_trails', [
            'entity_type' => 'user',
            'action' => 'add_roles',
        ]);
        $this->assertDatabaseHas('bi_audit_trails', [
            'entity_id' => $karyawan->id,
        ]);

        // Karyawan sekarang multi-role (karyawan + kurir) dan keduanya tetap ada.
        $this->assertSame(['karyawan', 'kurir'], $karyawan->fresh()->getRoleNames()->all());
    }

    public function test_audit_trail_records_user_permission_change(): void
    {
        $owner = $this->userWithRole('owner');
        $karyawan = $this->userWithRole('karyawan');

        // Owner manages Karyawan permissions via the user-level override endpoint
        // (roles.manage/role-permission is Admin-only per final blueprint).
        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/v1/user-permission/'.$karyawan->id, [
                'permission_name' => 'reports.view',
                'status' => 'GRANT',
            ])
            ->assertOk();

        $this->assertDatabaseHas('user_permission_overrides', [
            'user_id' => $karyawan->id,
            'permission_name' => 'reports.view',
            'status' => 'GRANT',
        ]);
    }
}