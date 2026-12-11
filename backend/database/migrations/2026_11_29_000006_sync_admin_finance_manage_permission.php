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
     * The existing V1 migration grants `finance.manage` only to Owner while
     * RolePermissionSeeder grants it to Admin too. V2 manual expense workflows
     * require the seeded behavior in migrated environments as well.
     */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::firstOrCreate([
            'name' => 'finance.manage',
            'guard_name' => 'web',
        ]);

        $admin = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        if (! $admin->hasPermissionTo($permission)) {
            $admin->givePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Revoke only the Admin grant added above. The permission itself is left
     * in place because Owner and other grants are not owned by this migration;
     * all lookups are guarded so missing rows are a no-op.
     */
    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionTable = config('permission.table_names.permissions', 'permissions');
        $roleTable = config('permission.table_names.roles', 'roles');
        $rolePermissionTable = config('permission.table_names.role_has_permissions', 'role_has_permissions');

        if (! Schema::hasTable($rolePermissionTable) || ! Schema::hasTable($permissionTable) || ! Schema::hasTable($roleTable)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return;
        }

        $permissionId = DB::table($permissionTable)
            ->where('name', 'finance.manage')
            ->where('guard_name', 'web')
            ->value('id');

        $adminRoleId = DB::table($roleTable)
            ->where('name', 'admin')
            ->where('guard_name', 'web')
            ->value('id');

        if ($permissionId !== null && $adminRoleId !== null) {
            DB::table($rolePermissionTable)
                ->where('permission_id', $permissionId)
                ->where('role_id', $adminRoleId)
                ->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
