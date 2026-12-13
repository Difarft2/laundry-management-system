<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Tests\CoreApiTestCase;

/**
 * Regression tests for RBAC Phase 3 — full multi-role management.
 *
 * Covers additive role management endpoints (add/remove) with actor/target
 * authorization, multi-role permission aggregation, DENY overrides, and guards
 * against self-modification, total role loss, and Admin-only bootstrap.
 */
final class MultiRoleManagementTest extends CoreApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    // ------------------------------------------------------------------
    // ADMIN
    // ------------------------------------------------------------------

    public function test_admin_can_add_karyawan_to_owner(): void
    {
        $admin = $this->userWithRole('admin');
        $owner = $this->userWithRole('owner');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$owner->id.'/roles', ['roles' => ['karyawan']])
            ->assertOk();

        $roles = $owner->fresh()->getRoleNames()->all();
        $this->assertContains('owner', $roles);
        $this->assertContains('karyawan', $roles);
    }

    public function test_admin_can_add_kurir_to_owner(): void
    {
        $admin = $this->userWithRole('admin');
        $owner = $this->userWithRole('owner');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$owner->id.'/roles', ['roles' => ['kurir']])
            ->assertOk();

        $roles = $owner->fresh()->getRoleNames()->all();
        $this->assertContains('owner', $roles);
        $this->assertContains('kurir', $roles);
    }

    public function test_admin_can_add_kurir_to_karyawan(): void
    {
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$karyawan->id.'/roles', ['roles' => ['kurir']])
            ->assertOk();

        $roles = $karyawan->fresh()->getRoleNames()->all();
        $this->assertContains('karyawan', $roles);
        $this->assertContains('kurir', $roles);
    }

    public function test_admin_can_add_owner_and_conditional_karyawan_kurir_combinations(): void
    {
        $admin = $this->userWithRole('admin');
        $owner = $this->userWithRole('owner');

        // Owner + Karyawan + Kurir all at once.
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$owner->id.'/roles', ['roles' => ['karyawan', 'kurir']])
            ->assertOk();

        $roles = $owner->fresh()->getRoleNames()->all();
        $this->assertEqualsCanonicalizing(['owner', 'karyawan', 'kurir'], $roles);
    }

    public function test_admin_can_remove_added_role_but_keep_original(): void
    {
        $admin = $this->userWithRole('admin');
        $owner = $this->userWithRole('owner');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$owner->id.'/roles', ['roles' => ['karyawan']])
            ->assertOk();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/users/'.$owner->id.'/roles/karyawan')
            ->assertOk();

        $roles = $owner->fresh()->getRoleNames()->all();
        $this->assertContains('owner', $roles);
        $this->assertNotContains('karyawan', $roles);
    }

    public function test_admin_cannot_create_admin_second(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'name' => 'Second Admin',
                'email' => 'second.admin@example.com',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'roles' => ['admin'],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'second.admin@example.com']);

        // Adding admin role to an existing account is forbidden too.
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$this->userWithRole('karyawan')->id.'/roles', ['roles' => ['admin']])
            ->assertForbidden();
    }

    public function test_admin_cannot_change_own_role(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$admin->id.'/roles', ['roles' => ['owner']])
            ->assertForbidden();

        $this->assertSame(['admin'], $admin->fresh()->getRoleNames()->all());
    }

    public function test_admin_cannot_remove_self_roles(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/users/'.$admin->id.'/roles/karyawan')
            ->assertForbidden();

        $this->assertSame(['admin'], $admin->fresh()->getRoleNames()->all());
    }

    public function test_admin_cannot_remove_last_owner(): void
    {
        $admin = $this->userWithRole('admin');
        $owner = $this->userWithRole('owner');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/users/'.$owner->id.'/roles/owner')
            ->assertStatus(422);

        $this->assertContains('owner', $owner->fresh()->getRoleNames()->all());
    }

    public function test_admin_cannot_manage_admin_account(): void
    {
        $admin = $this->userWithRole('admin');
        $otherAdmin = $this->userWithRole('admin');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$otherAdmin->id.'/roles', ['roles' => ['karyawan']])
            ->assertForbidden();
        $this->assertSame(['admin'], $otherAdmin->fresh()->getRoleNames()->all());
    }

    // ------------------------------------------------------------------
    // OWNER
    // ------------------------------------------------------------------

    public function test_owner_can_add_kurir_to_karyawan(): void
    {
        $owner = $this->userWithRole('owner');
        $karyawan = $this->userWithRole('karyawan');

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/v1/users/'.$karyawan->id.'/roles', ['roles' => ['kurir']])
            ->assertOk();

        $roles = $karyawan->fresh()->getRoleNames()->all();
        $this->assertContains('karyawan', $roles);
        $this->assertContains('kurir', $roles);
    }

    public function test_owner_can_add_karyawan_to_kurir(): void
    {
        $owner = $this->userWithRole('owner');
        $kurir = $this->userWithRole('kurir');

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/v1/users/'.$kurir->id.'/roles', ['roles' => ['karyawan']])
            ->assertOk();

        $roles = $kurir->fresh()->getRoleNames()->all();
        $this->assertContains('kurir', $roles);
        $this->assertContains('karyawan', $roles);
    }

    public function test_owner_can_remove_karyawan_from_kurir_keeping_kurir(): void
    {
        $owner = $this->userWithRole('owner');
        $kurir = $this->userWithRole('kurir');
        $kurir->assignRole('karyawan');

        $this->actingAs($owner, 'sanctum')
            ->deleteJson('/api/v1/users/'.$kurir->id.'/roles/karyawan')
            ->assertOk();

        $roles = $kurir->fresh()->getRoleNames()->all();
        $this->assertContains('kurir', $roles);
        $this->assertNotContains('karyawan', $roles);
    }

    public function test_owner_cannot_add_owner(): void
    {
        $owner = $this->userWithRole('owner');
        $karyawan = $this->userWithRole('karyawan');

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/v1/users/'.$karyawan->id.'/roles', ['roles' => ['owner']])
            ->assertForbidden();

        $this->assertNotContains('owner', $karyawan->fresh()->getRoleNames()->all());
    }

    public function test_owner_cannot_add_admin(): void
    {
        $owner = $this->userWithRole('owner');
        $karyawan = $this->userWithRole('karyawan');

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/v1/users/'.$karyawan->id.'/roles', ['roles' => ['admin']])
            ->assertForbidden();

        $this->assertNotContains('admin', $karyawan->fresh()->getRoleNames()->all());
    }

    public function test_owner_cannot_manage_another_owner(): void
    {
        $owner = $this->userWithRole('owner');
        $otherOwner = $this->userWithRole('owner');

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/v1/users/'.$otherOwner->id.'/roles', ['roles' => ['karyawan']])
            ->assertForbidden();

        $this->assertSame(['owner'], $otherOwner->fresh()->getRoleNames()->all());
    }

    public function test_owner_cannot_change_own_role(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/v1/users/'.$owner->id.'/roles', ['roles' => ['karyawan']])
            ->assertForbidden();

        $this->assertSame(['owner'], $owner->fresh()->getRoleNames()->all());
    }

    // ------------------------------------------------------------------
    // KARYAWAN / KURIR
    // ------------------------------------------------------------------

    public function test_karyawan_cannot_manage_roles(): void
    {
        $karyawan = $this->userWithRole('karyawan');
        $owner = $this->userWithRole('owner');

        $this->actingAs($karyawan, 'sanctum')
            ->postJson('/api/v1/users/'.$owner->id.'/roles', ['roles' => ['kurir']])
            ->assertForbidden();

        $this->actingAs($karyawan, 'sanctum')
            ->deleteJson('/api/v1/users/'.$owner->id.'/roles/karyawan')
            ->assertForbidden();
    }

    public function test_kurir_cannot_manage_roles(): void
    {
        $kurir = $this->userWithRole('kurir');
        $owner = $this->userWithRole('owner');

        $this->actingAs($kurir, 'sanctum')
            ->postJson('/api/v1/users/'.$owner->id.'/roles', ['roles' => ['karyawan']])
            ->assertForbidden();

        $this->actingAs($kurir, 'sanctum')
            ->deleteJson('/api/v1/users/'.$owner->id.'/roles/kurir')
            ->assertForbidden();
    }

    public function test_karyawan_cannot_escalate_own_privilege(): void
    {
        $karyawan = $this->userWithRole('karyawan');

        $this->actingAs($karyawan, 'sanctum')
            ->postJson('/api/v1/users/'.$karyawan->id.'/roles', ['roles' => ['owner']])
            ->assertForbidden();

        $this->assertSame(['karyawan'], $karyawan->fresh()->getRoleNames()->all());
    }

    public function test_kurir_cannot_escalate_own_privilege(): void
    {
        $kurir = $this->userWithRole('kurir');

        $this->actingAs($kurir, 'sanctum')
            ->postJson('/api/v1/users/'.$kurir->id.'/roles', ['roles' => ['owner']])
            ->assertForbidden();

        $this->assertSame(['kurir'], $kurir->fresh()->getRoleNames()->all());
    }

    public function test_karyawan_cannot_remove_own_role(): void
    {
        $karyawan = $this->userWithRole('karyawan');

        $this->actingAs($karyawan, 'sanctum')
            ->deleteJson('/api/v1/users/'.$karyawan->id.'/roles/karyawan')
            ->assertForbidden();

        $this->assertSame(['karyawan'], $karyawan->fresh()->getRoleNames()->all());
    }

    // ------------------------------------------------------------------
    // MULTI-ROLE BEHAVIOR
    // ------------------------------------------------------------------

    public function test_old_role_persists_after_adding_new_role(): void
    {
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$karyawan->id.'/roles', ['roles' => ['kurir']])
            ->assertOk();

        $this->assertSame(['karyawan', 'kurir'], $karyawan->fresh()->getRoleNames()->all());
        // Old role is NOT lost.
        $this->assertTrue($karyawan->fresh()->hasRole('karyawan'));
    }

    public function test_unselected_role_persists_after_removal(): void
    {
        $admin = $this->userWithRole('admin');
        $owner = $this->userWithRole('owner');
        $owner->assignRole(['karyawan', 'kurir']);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/users/'.$owner->id.'/roles/karyawan')
            ->assertOk();

        $roles = $owner->fresh()->getRoleNames()->all();
        $this->assertContains('owner', $roles);
        $this->assertContains('kurir', $roles);
        $this->assertNotContains('karyawan', $roles);
    }

    public function test_aggregated_permissions_for_multi_role(): void
    {
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        // Karyawan owns orders.update; adding owner grants owner permissions.
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$karyawan->id.'/roles', ['roles' => ['owner']])
            ->assertOk();

        $user = $karyawan->fresh();

        // Multi-role user has aggregated permissions: owner-level permissions plus karyawan ones.
        $this->assertTrue($user->hasRole('owner'));
        $this->assertTrue($user->hasRole('karyawan'));

        // Owner permission example (e.g. bi.expenses.view) should be available now.
        $this->assertTrue($user->hasPermissionTo('bi.expenses.view'));
        // Karyawan permission example remains available.
        $this->assertTrue($user->hasPermissionTo('orders.update'));
    }

    public function test_deny_override_still_blocks_permission_from_extra_role(): void
    {
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        // Deny a permission via override.
        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/user-permission/'.$karyawan->id, [
                'permission_name' => 'orders.update',
                'status' => 'DENY',
            ])
            ->assertOk();

        $this->assertFalse($karyawan->fresh()->hasPermissionTo('orders.update'));

        // Add kurir role — DENY must still hold (overrides are per-user, not per-role).
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$karyawan->id.'/roles', ['roles' => ['kurir']])
            ->assertOk();

        $this->assertFalse($karyawan->fresh()->hasPermissionTo('orders.update'));
    }

    public function test_account_cannot_lose_all_roles_via_remove(): void
    {
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        // Try to remove the only role; should be rejected.
        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/users/'.$karyawan->id.'/roles/karyawan')
            ->assertStatus(422);

        $this->assertSame(['karyawan'], $karyawan->fresh()->getRoleNames()->all());
    }

    public function test_update_endpoint_rejects_roles_body_forbidden(): void
    {
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/users/'.$karyawan->id, ['roles' => ['owner']])
            ->assertUnprocessable();

        $this->assertSame(['karyawan'], $karyawan->fresh()->getRoleNames()->all());
    }

    public function test_multi_role_user_resource_lists_all_roles_and_permissions(): void
    {
        $admin = $this->userWithRole('admin');
        $owner = $this->userWithRole('owner');
        $owner->assignRole('karyawan');

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/users/'.$owner->id)
            ->assertOk();

        $roles = $response->json('data.roles');
        $this->assertContains('owner', $roles);
        $this->assertContains('karyawan', $roles);
        $this->assertNotEmpty($response->json('data.permissions'));
    }

    public function test_add_roles_is_idempotent_and_transactional(): void
    {
        $admin = $this->userWithRole('admin');
        $owner = $this->userWithRole('owner');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$owner->id.'/roles', ['roles' => ['karyawan', 'kurir']])
            ->assertOk();

        // Adding again should not duplicate and should keep all roles.
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users/'.$owner->id.'/roles', ['roles' => ['karyawan', 'kurir']])
            ->assertOk();

        $roles = $owner->fresh()->getRoleNames()->all();
        $this->assertSame(3, count(array_unique($roles)));
        $this->assertContains('owner', $roles);
        $this->assertContains('karyawan', $roles);
        $this->assertContains('kurir', $roles);
    }

    public function test_admin_role_cannot_be_removed_via_api(): void
    {
        $admin = $this->userWithRole('admin');
        $kurir = $this->userWithRole('kurir');
        $kurir->assignRole('owner'); // Assign extra role so removal won't be empty

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/users/'.$kurir->id.'/roles/admin')
            ->assertForbidden();
    }

    public function test_multi_role_middleware_allows_either_role_permission(): void
    {
        $admin = $this->userWithRole('admin');
        $user = User::factory()->create(['name' => 'Hybrid', 'email' => 'hybrid@example.test', 'status' => 'active']);
        // Assign Karyawan + Kurir
        $user->assignRole(['karyawan', 'kurir']);

        // Both Karyawan and Kurir have delivery.view, which is checked at GET /api/v1/delivery-tasks.
        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/delivery-tasks')
            ->assertOk();
    }
}