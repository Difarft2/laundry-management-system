<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * @var array<string, list<string>>
     */
    private const ROLE_PERMISSIONS = [
        'owner' => [
            'bi.dashboard.view',
            'bi.finance.view',
            'bi.reports.view',
            'bi.reports.operational.view',
            'bi.export',
            'bi.payments.view',
            'bi.payments.create',
            'bi.payments.verify',
            'bi.payments.reopen',
            'bi.payments.audit',
            'bi.refunds.request',
            'bi.refunds.approve',
            'bi.refunds.pay',
            'bi.refunds.view',
            'bi.expenses.view',
            'bi.expenses.create',
            'bi.expenses.manage',
            'bi.expense-categories.manage',
            'bi.customers.view',
            'bi.customers.manage',
            'bi.customers.review',
            'bi.regions.view',
            'bi.regions.manage',
            'bi.logistics.view',
            'bi.logistics.update',
            'bi.logistics.manage',
            'bi.orders.view',
            'bi.orders.manage',
            'bi.audit.view',
            'bi.void.manage',
        ],
        'admin' => [
            'bi.dashboard.view',
            'bi.finance.view',
            'bi.reports.view',
            'bi.reports.operational.view',
            'bi.export',
            'bi.payments.view',
            'bi.payments.create',
            'bi.payments.verify',
            'bi.payments.audit',
            'bi.refunds.request',
            'bi.refunds.view',
            'bi.expenses.view',
            'bi.expenses.create',
            'bi.expenses.manage',
            'bi.customers.view',
            'bi.customers.manage',
            'bi.customers.review',
            'bi.regions.view',
            'bi.logistics.view',
            'bi.logistics.update',
            'bi.logistics.manage',
            'bi.orders.view',
            'bi.orders.manage',
            'bi.audit.view',
            'bi.void.manage',
        ],
        'karyawan' => [
            'bi.dashboard.view',
            'bi.reports.operational.view',
            'bi.payments.view',
            'bi.payments.create',
            'bi.refunds.request',
            'bi.logistics.view',
            'bi.logistics.update',
            'bi.logistics.manage',
            'bi.orders.view',
            'bi.orders.manage',
            'bi.orders.update-status',
            'bi.delivery.update-status',
        ],
        'kurir' => [
            'bi.dashboard.view',
            'bi.logistics.view',
            'bi.logistics.update',
            'bi.delivery.update-status',
        ],
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = array_values(array_unique(array_merge(...array_values(self::ROLE_PERMISSIONS))));

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        foreach (self::ROLE_PERMISSIONS as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $role->givePermissionTo($rolePermissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse only this migration's grants. Role and permission lookups are
     * done through the query builder so a missing role/permission can never
     * throw, and a permission is deleted only when nothing else references it.
     */
    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionTable = config('permission.table_names.permissions', 'permissions');
        $roleTable = config('permission.table_names.roles', 'roles');
        $rolePermissionTable = config('permission.table_names.role_has_permissions', 'role_has_permissions');
        $modelPermissionTable = config('permission.table_names.model_has_permissions', 'model_has_permissions');

        if (! Schema::hasTable($permissionTable)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return;
        }

        $permissionNames = array_values(array_unique(array_merge(...array_values(self::ROLE_PERMISSIONS))));
        $permissions = DB::table($permissionTable)
            ->where('guard_name', 'web')
            ->whereIn('name', $permissionNames)
            ->pluck('id', 'name');

        $permissionIds = $permissions->values()->map(fn ($id) => (int) $id)->all();

        if ($permissionIds !== []) {
            $roles = Schema::hasTable($roleTable)
                ? DB::table($roleTable)
                    ->where('guard_name', 'web')
                    ->whereIn('name', array_keys(self::ROLE_PERMISSIONS))
                    ->pluck('id', 'name')
                : collect();

            if (Schema::hasTable($rolePermissionTable)) {
                foreach (self::ROLE_PERMISSIONS as $roleName => $rolePermissions) {
                    if (! $roles->has($roleName)) {
                        continue;
                    }

                    $rolePermissionIds = array_values(array_filter(array_map(
                        fn (string $name): ?int => isset($permissions[$name]) ? (int) $permissions[$name] : null,
                        $rolePermissions,
                    )));

                    if ($rolePermissionIds !== []) {
                        DB::table($rolePermissionTable)
                            ->where('role_id', $roles[$roleName])
                            ->whereIn('permission_id', $rolePermissionIds)
                            ->delete();
                    }
                }
            }

            $stillReferenced = [];

            if (Schema::hasTable($rolePermissionTable)) {
                $stillReferenced = DB::table($rolePermissionTable)
                    ->whereIn('permission_id', $permissionIds)
                    ->pluck('permission_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }

            if (Schema::hasTable($modelPermissionTable)) {
                $stillReferenced = array_merge($stillReferenced, DB::table($modelPermissionTable)
                    ->whereIn('permission_id', $permissionIds)
                    ->pluck('permission_id')
                    ->map(fn ($id) => (int) $id)
                    ->all());
            }

            if (Schema::hasTable('user_permission_overrides')) {
                $overriddenNames = DB::table('user_permission_overrides')
                    ->whereIn('permission_name', $permissionNames)
                    ->pluck('permission_name')
                    ->all();

                $stillReferenced = array_merge($stillReferenced, $permissions
                    ->only($overriddenNames)
                    ->map(fn ($id) => (int) $id)
                    ->values()
                    ->all());
            }

            $deletable = array_values(array_diff($permissionIds, $stillReferenced));

            if ($deletable !== []) {
                DB::table($permissionTable)->whereIn('id', $deletable)->delete();
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
