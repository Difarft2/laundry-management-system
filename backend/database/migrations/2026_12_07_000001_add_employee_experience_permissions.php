<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Employee Experience adalah domain terisolasi. Permission-nya sengaja dipisah
 * dari permission V1/BI agar batas akses jelas dan back-end tetap jadi penentu
 * (bukan sekadar menu sidebar yang disembunyikan).
 *
 * Additive only: tidak mencabut grant apa pun yang sudah ada.
 */
return new class extends Migration
{
    /** @var list<string> */
    private const PERMISSIONS = [
        'employee.dashboard.view',
        'employee.daily-recap.view',
    ];

    /** @var list<string> */
    private const ROLES = ['owner', 'admin', 'karyawan'];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect(self::PERMISSIONS)->map(fn (string $name) => Permission::firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]));

        foreach (self::ROLES as $roleName) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->givePermissionTo($permissions->all());
        }
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::ROLES as $roleName) {
            $role = Role::findByName($roleName, 'web');

            if (! $role) {
                continue;
            }

            foreach (self::PERMISSIONS as $permission) {
                if ($role->hasPermissionTo($permission)) {
                    $role->revokePermissionTo($permission);
                }
            }
        }

        DB::table('permissions')->whereIn('name', self::PERMISSIONS)->delete();
    }
};
