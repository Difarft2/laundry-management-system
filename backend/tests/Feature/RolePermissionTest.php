<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user->fresh();
    }

    public function test_only_owner_and_karyawan_can_create_orders(): void
    {
        $this->assertTrue(
            $this->userWithRole('karyawan')->hasPermissionTo('orders.create')
        );
        $this->assertTrue(
            $this->userWithRole('owner')->hasPermissionTo('orders.create')
        );

        foreach (['admin', 'kurir'] as $role) {
            $this->assertFalse(
                $this->userWithRole($role)->hasPermissionTo('orders.create'),
                "Role {$role} tidak boleh memiliki orders.create."
            );
        }
    }

    public function test_admin_has_agreed_v1_matrix_without_order_fulfillment_rights(): void
    {
        $admin = $this->userWithRole('admin');

        // Admin: V1 operational read + user/service/payment-method CRUD.
        $readPermissions = [
            'dashboard.view',
            'users.view',
            'services.view',
            'service-times.view',
            'payment-methods.view',
            'orders.view',
            'payments.view',
            'laundry.view',
            'delivery.view',
            'reports.view',
            'finance.view',
        ];

        foreach ($readPermissions as $permission) {
            $this->assertTrue(
                $admin->hasPermissionTo($permission),
                "Admin harus memiliki {$permission}."
            );
        }

        // Admin manages users, services, service-times, payment-methods in V1.
        // P0 final: services/service-times/payment-methods CRUD are Owner-only;
        // Admin is read-only for those master-data tables.
        $managementPermissions = [
            'users.create',
            'users.update',
            'users.delete',
        ];

        foreach ($managementPermissions as $permission) {
            $this->assertTrue(
                $admin->hasPermissionTo($permission),
                "Admin harus memiliki {$permission}."
            );
        }

        // Admin: read-only on master-data CRUD (Owner-only per P0 final).
        $forbiddenManagementPermissions = [
            'services.create',
            'services.update',
            'services.delete',
            'service-times.create',
            'service-times.update',
            'service-times.delete',
            'payment-methods.create',
            'payment-methods.update',
            'payment-methods.delete',
        ];

        foreach ($forbiddenManagementPermissions as $permission) {
            $this->assertFalse(
                $admin->hasPermissionTo($permission),
                "Admin tidak boleh memiliki {$permission}."
            );
        }

        // Admin is read-only for laundry/delivery mutations; no order fulfillment;
        // no finance.manage; no user approval.
        $writePermissions = [
            'orders.create',
            'orders.update',
            'orders.update-status',
            'payments.create',
            'laundry.update',
            'delivery.assign',
            'delivery.update',
            'delivery.verify',
            'users.approve',
            'finance.manage',
        ];

        // Admin HAS orders.delete (V1 contract) but is read-only on order
        // fulfillment; the forbidden set excludes it.
        $this->assertTrue($admin->hasPermissionTo('orders.delete'));

        foreach ($writePermissions as $permission) {
            $this->assertFalse(
                $admin->hasPermissionTo($permission),
                "Admin tidak boleh memiliki {$permission}."
            );
        }

        // Admin manages technical system settings (system.manage) and role access.
        $this->assertTrue($admin->hasPermissionTo('system.manage'));
        $this->assertTrue($admin->hasPermissionTo('roles.manage'));
        // Admin does NOT own business configuration (Owner-only).
        $this->assertFalse($admin->hasPermissionTo('business.manage'));
    }

    public function test_owner_has_order_payment_and_master_data_authority(): void
    {
        $owner = $this->userWithRole('owner');

        // P0 final: Owner may create/update orders, record payments, and manage
        // master data (services, service-times, payment-methods).
        $grantedPermissions = [
            'orders.create',
            'orders.update',
            'orders.update-status',
            'payments.create',
            'services.create',
            'services.update',
            'services.delete',
            'service-times.create',
            'service-times.update',
            'service-times.delete',
            'payment-methods.create',
            'payment-methods.update',
            'payment-methods.delete',
            'laundry.update',
        ];

        foreach ($grantedPermissions as $permission) {
            $this->assertTrue(
                $owner->hasPermissionTo($permission),
                "Owner harus memiliki {$permission}."
            );
        }

        // P0 final decision: Owner HAS users.delete, but controller-level
        // target-role enforcement restricts the target to Karyawan/Kurir only
        // (Owner tidak boleh menghapus/mengelola Admin atau Owner).
        $this->assertTrue(
            $owner->hasPermissionTo('users.delete'),
            'Owner harus memiliki users.delete (target dibatasi Karyawan/Kurir di controller).'
        );

        // Owner remains forbidden from delivery mutation.
        $forbiddenPermissions = [
            'delivery.assign',
            'delivery.update',
            'delivery.verify',
        ];

        foreach ($forbiddenPermissions as $permission) {
            $this->assertFalse(
                $owner->hasPermissionTo($permission),
                "Owner tidak boleh memiliki {$permission}."
            );
        }

        // FEATURE_MATRIX §3: P0 final — roles.manage is Admin-only (Owner is
        // denied on the role-permission endpoint), system.manage (technical
        // settings) is Admin-only, business.manage is Owner-only for business
        // config. finance.manage is Owner-only per RBAC contract (Expenses menu).
        $this->assertFalse($owner->hasPermissionTo('roles.manage'));
        $this->assertFalse($owner->hasPermissionTo('system.manage'));
        $this->assertTrue($owner->hasPermissionTo('business.manage'));
        $this->assertTrue($owner->hasPermissionTo('finance.manage'));

        $allowedPermissions = [
            'dashboard.view',
            'users.view',
            'users.create',
            'users.update',
            'orders.view',
            'payments.view',
            'delivery.view',
            'reports.view',
        ];

        foreach ($allowedPermissions as $permission) {
            $this->assertTrue(
                $owner->hasPermissionTo($permission),
                "Owner harus memiliki {$permission}."
            );
        }
    }

    public function test_karyawan_can_create_orders_but_not_manage_master_data(): void
    {
        $karyawan = $this->userWithRole('karyawan');

        $allowedPermissions = [
            'orders.create',
            'orders.view',
            'orders.update',
            'orders.update-status',
            'services.view',
            'service-times.view',
            'payment-methods.view',
            'payments.create',
            'laundry.update',
        ];

        foreach ($allowedPermissions as $permission) {
            $this->assertTrue(
                $karyawan->hasPermissionTo($permission),
                "Karyawan harus memiliki {$permission}."
            );
        }

        // P0 final: Karyawan is operational read-only on master data (services,
        // service-times, payment-methods CRUD are Owner-only).
        $forbiddenMasterData = [
            'services.create',
            'services.update',
            'services.delete',
            'service-times.create',
            'service-times.update',
            'service-times.delete',
            'payment-methods.create',
            'payment-methods.update',
            'payment-methods.delete',
        ];

        foreach ($forbiddenMasterData as $permission) {
            $this->assertFalse(
                $karyawan->hasPermissionTo($permission),
                "Karyawan tidak boleh memiliki {$permission}."
            );
        }

        $this->assertFalse($karyawan->hasPermissionTo('reports.view'));
        $this->assertFalse($karyawan->hasPermissionTo('users.view'));
        $this->assertFalse($karyawan->hasPermissionTo('settings.manage'));
        $this->assertFalse($karyawan->hasPermissionTo('roles.manage'));
        $this->assertFalse($karyawan->hasPermissionTo('system.manage'));
        $this->assertFalse($karyawan->hasPermissionTo('business.manage'));
    }

    public function test_kurir_only_has_delivery_access(): void
    {
        $kurir = $this->userWithRole('kurir');

        $this->assertTrue($kurir->hasPermissionTo('dashboard.view'));
        $this->assertTrue($kurir->hasPermissionTo('delivery.view'));
        $this->assertTrue($kurir->hasPermissionTo('delivery.update'));

        $forbiddenPermissions = [
            'orders.view',
            'orders.create',
            'orders.update',
            'payments.view',
            'payments.create',
            'services.view',
            'service-times.view',
            'payment-methods.view',
            'laundry.view',
            'users.view',
            'reports.view',
            'delivery.assign',
            'settings.manage',
            'roles.manage',
        ];

        foreach ($forbiddenPermissions as $permission) {
            $this->assertFalse(
                $kurir->hasPermissionTo($permission),
                "Kurir tidak boleh memiliki {$permission}."
            );
        }
    }

    public function test_permission_seeder_is_idempotent_and_preserves_each_role_access(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $permissionCount = Permission::count();
        $roleCount = Role::count();
        $this->seed(RolePermissionSeeder::class);

        $this->assertSame($permissionCount, Permission::count());
        $this->assertSame($roleCount, Role::count());

        $admin = $this->userWithRole('admin');
        $owner = $this->userWithRole('owner');
        $karyawan = $this->userWithRole('karyawan');
        $kurir = $this->userWithRole('kurir');

        // RBAC contract: Owner and Admin are read-only on delivery.
        $this->assertFalse($owner->hasPermissionTo('delivery.verify'));
        $this->assertFalse($admin->hasPermissionTo('delivery.verify'));
        $this->assertFalse($owner->hasPermissionTo('delivery.assign'));
        $this->assertFalse($admin->hasPermissionTo('delivery.update'));

        // Karyawan mutates laundry and delivery flows (master data read-only).
        $this->assertTrue($karyawan->hasPermissionTo('service-times.view'));
        $this->assertTrue($karyawan->hasPermissionTo('laundry.update'));
        $this->assertTrue($karyawan->hasPermissionTo('delivery.assign'));
        $this->assertTrue($karyawan->hasPermissionTo('delivery.verify'));

        // Kurir updates delivery status only.
        $this->assertTrue($kurir->hasPermissionTo('delivery.update'));
        $this->assertFalse($kurir->hasPermissionTo('delivery.assign'));
    }

    public function test_repeated_seeding_keeps_existing_bi_role_permissions(): void
    {
        $biGrants = [
            'owner' => ['bi.refunds.approve', 'bi.void.manage', 'bi.export'],
            'admin' => ['bi.export', 'bi.void.manage'],
            'karyawan' => ['bi.orders.manage'],
            'kurir' => ['bi.logistics.update'],
        ];

        foreach (array_merge(...array_values($biGrants)) as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        foreach ($biGrants as $roleName => $permissions) {
            Role::findByName($roleName, 'web')->givePermissionTo($permissions);
        }

        $permissionCount = Permission::count();
        $roleCount = Role::count();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $this->assertSame($permissionCount, Permission::count());
        $this->assertSame($roleCount, Role::count());

        foreach ($biGrants as $roleName => $permissions) {
            $role = Role::findByName($roleName, 'web');

            foreach ($permissions as $permission) {
                $this->assertTrue(
                    $role->hasPermissionTo($permission),
                    "Role {$roleName} harus tetap memiliki {$permission} setelah seeding."
                );
            }
        }

        $this->assertTrue($this->userWithRole('admin')->hasPermissionTo('users.create'));
        $this->assertTrue($this->userWithRole('karyawan')->hasPermissionTo('orders.create'));
        $this->assertTrue($this->userWithRole('kurir')->hasPermissionTo('delivery.update'));
    }

    public function test_owner_and_admin_can_create_orders_via_api(): void
    {
        $ownerResponse = $this->actingAs($this->userWithRole('owner'), 'sanctum')
            ->postJson('/api/v1/orders', []);

        // Owner has orders.create per P0 final spec (body validation happens next).
        $this->assertNotSame(403, $ownerResponse->status());
        $ownerResponse->assertJsonValidationErrors('nama_pelanggan');

        $adminResponse = $this->actingAs($this->userWithRole('admin'), 'sanctum')
            ->postJson('/api/v1/orders', []);

        // Admin does NOT have orders.create (read-only on order creation).
        $adminResponse->assertForbidden();
    }

    public function test_bi_permissions_cannot_be_managed_or_listed_through_v1_endpoints(): void
    {
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/role-permission/karyawan', [
                'permissions' => [
                    ['name' => 'bi.refunds.approve', 'status' => 'GRANT'],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('permissions.0.name');
        $this->assertFalse($karyawan->fresh()->hasPermissionTo('bi.refunds.approve'));

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/user-permission/'.$karyawan->id, [
                'permission_name' => 'bi.export',
                'status' => 'GRANT',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('permission_name');
        $this->assertDatabaseMissing('user_permission_overrides', [
            'user_id' => $karyawan->id,
            'permission_name' => 'bi.export',
        ]);

        $rolePermissions = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/role-permission/karyawan')
            ->assertOk()
            ->json('permissions');
        $this->assertArrayHasKey('orders.create', $rolePermissions);
        $this->assertSame([], $this->biPermissionKeys($rolePermissions));

        $userPermissions = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/user-permission/'.$karyawan->id)
            ->assertOk()
            ->json('permissions');
        $this->assertArrayHasKey('orders.view', $userPermissions);
        $this->assertSame([], $this->biPermissionKeys($userPermissions));
    }

    public function test_non_admin_roles_cannot_grant_bi_permissions_through_v1_endpoints(): void
    {
        $target = $this->userWithRole('karyawan');

        foreach (['karyawan', 'kurir'] as $role) {
            $actor = $this->userWithRole($role);

            $this->actingAs($actor, 'sanctum')
                ->getJson('/api/v1/role-permission/karyawan')
                ->assertForbidden();

            $this->actingAs($actor, 'sanctum')
                ->putJson('/api/v1/role-permission/karyawan', [
                    'permissions' => [
                        ['name' => 'bi.refunds.approve', 'status' => 'GRANT'],
                    ],
                ])
                ->assertForbidden();

            $this->actingAs($actor, 'sanctum')
                ->getJson('/api/v1/user-permission/'.$target->id)
                ->assertForbidden();

            $this->actingAs($actor, 'sanctum')
                ->putJson('/api/v1/user-permission/'.$target->id, [
                    'permission_name' => 'bi.refunds.approve',
                    'status' => 'GRANT',
                ])
                ->assertForbidden();
        }

        // Owner may manage Karyawan permissions via user-level overrides
        // (roles.manage/role-permission is Admin-only per final blueprint), but
        // is still forbidden from managing BI permissions (retired domain)
        // through the V1 endpoints.
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/v1/role-permission/karyawan')
            ->assertForbidden();

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/v1/user-permission/'.$target->id)
            ->assertOk();

        $ownerRoleResponse = $this->actingAs($owner, 'sanctum')
            ->putJson('/api/v1/role-permission/karyawan', [
                'permissions' => [
                    ['name' => 'bi.refunds.approve', 'status' => 'GRANT'],
                ],
            ]);
        $this->assertTrue(
            in_array($ownerRoleResponse->status(), [403, 422], true),
            'Owner must be forbidden from granting BI permission via V1 role-permission.'
        );

        $ownerUserResponse = $this->actingAs($owner, 'sanctum')
            ->putJson('/api/v1/user-permission/'.$target->id, [
                'permission_name' => 'bi.refunds.approve',
                'status' => 'GRANT',
            ]);
        $this->assertTrue(
            in_array($ownerUserResponse->status(), [403, 422], true),
            'Owner must be forbidden from granting BI permission per-user via V1.'
        );

        $this->assertFalse($target->fresh()->hasPermissionTo('bi.refunds.approve'));
        $this->assertDatabaseMissing('user_permission_overrides', [
            'permission_name' => 'bi.refunds.approve',
        ]);
    }

    /**
     * @param  array<string, mixed>  $permissions
     * @return list<string>
     */
    private function biPermissionKeys(array $permissions): array
    {
        return array_values(array_filter(
            array_keys($permissions),
            static fn ($name): bool => is_string($name) && str_starts_with($name, 'bi.')
        ));
    }
}
