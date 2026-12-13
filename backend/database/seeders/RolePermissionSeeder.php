<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeder permission peran untuk Development/testing dan instalasi bersih.
 *
 * Catatan penting:
 * - Seeder TIDAK menggunakan syncPermissions()/syncRoles(). Ia hanya
 *   firstOrCreate permission + grant tambahan yang memang bagian kontrak.
 * - Seeder tidak menimpa grant domain lain (mis. employee.*, audit V2)
 *   dan tidak mencabut grant yang dikelola migration lain.
 * - Kontrak RBAC yang disetujui (lihat migration konsolidasi) adalah acuan.
 *
 * Untuk koreksi permanen pada database existing, gunakan migration
 * (2026_12_10_000001_consolidate_rbac_baseline), bukan seeder.
 */
class RolePermissionSeeder extends Seeder
{
    /**
     * Permission V1/BI domain teras yang harus selalu ada.
     *
     * @var list<string>
     */
    private const PERMISSIONS = [
        'dashboard.view',

        'users.view',
        'users.create',
        'users.update',
        'users.delete',
        'users.approve',

        'services.view',
        'services.create',
        'services.update',
        'services.delete',
        'service-times.view',
        'service-times.create',
        'service-times.update',
        'service-times.delete',
        'payment-methods.view',
        'payment-methods.create',
        'payment-methods.update',
        'payment-methods.delete',

        'orders.view',
        'orders.create',
        'orders.update',
        'orders.update-status',
        'orders.delete',

        'payments.view',
        'payments.create',

        'laundry.view',
        'laundry.update',

        'delivery.view',
        'delivery.assign',
        'delivery.update',
        'delivery.verify',

        'reports.view',
        'system.manage',
        'business.manage',
        'settings.manage', // legacy/deprecated: tetap dibuat untuk kompatibilitas data existing
        'roles.manage',
        'finance.view',
        'finance.manage',
    ];

    /**
     * Matriks kontrak peran (grant tambahan). Tidak ada pencabutan di sini:
     * pencabutan kontrak ditangani migration konsolidasi.
     *
     * @var array<string, list<string>>
     */
    private const ROLE_GRANTS = [
        'owner' => [
            'dashboard.view',
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'services.view',
            'services.create',
            'services.update',
            'services.delete',
            'service-times.view',
            'service-times.create',
            'service-times.update',
            'service-times.delete',
            'payment-methods.view',
            'payment-methods.create',
            'payment-methods.update',
            'payment-methods.delete',
            'orders.view',
            'orders.create',
            'orders.update',
            'orders.update-status',
            'payments.view',
            'payments.create',
            'laundry.view',
            'laundry.update',
            'delivery.view',
            'reports.view',
            'finance.view',
            'finance.manage',
            'business.manage',
        ],
        'admin' => [
            'dashboard.view',
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'services.view',
            'service-times.view',
            'payment-methods.view',
            'orders.view',
            'orders.delete',
            'payments.view',
            'laundry.view',
            'delivery.view',
            'reports.view',
            'finance.view',
            'system.manage',
            'roles.manage',
        ],
        'karyawan' => [
            'dashboard.view',
            'services.view',
            'service-times.view',
            'payment-methods.view',
            'orders.view',
            'orders.create',
            'orders.update',
            'orders.update-status',
            'payments.view',
            'payments.create',
            'laundry.view',
            'laundry.update',
            'delivery.view',
            'delivery.update',
            'delivery.assign',
            'delivery.verify',
        ],
        'kurir' => [
            'dashboard.view',
            'delivery.view',
            'delivery.update',
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        foreach (self::ROLE_GRANTS as $roleName => $permissions) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            // grant tambahan yang memang kontrak; idempotent.
            $role->givePermissionTo($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}