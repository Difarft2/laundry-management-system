<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * RBAC Phase 2 Synchronization Migration (Revision 4).
 *
 * Forward-only synchronization of the explicit V1 RBAC catalog.
 * Only permissions listed in the V1 catalog may have their role grants
 * synchronized or revoked. BI permissions are completely frozen.
 * Non-BI permissions outside the catalog are out of scope and left unchanged.
 *
 * This migration is self-sufficient on a fresh installation and also works
 * on existing installations with legacy grants. It uses a transaction and
 * is idempotent.
 *
 * V1 Catalog (permissions explicitly in scope for synchronization):
 *   dashboard.view
 *   users.view, users.create, users.update, users.delete
 *   services.view, services.create, services.update, services.delete
 *   service-times.view, service-times.create, service-times.update, service-times.delete
 *   payment-methods.view, payment-methods.create, payment-methods.update, payment-methods.delete
 *   orders.view, orders.create, orders.update, orders.update-status, orders.delete
 *   payments.view, payments.create
 *   laundry.view, laundry.update
 *   delivery.view, delivery.assign, delivery.update, delivery.verify
 *   reports.view
 *   system.manage
 *   business.manage
 *   roles.manage
 *   finance.view
 *   finance.manage
 *   employee.dashboard.view
 *   employee.daily-recap.view
 *
 * BI permissions (bi.*) are completely frozen — never touched by this migration.
 * Permission records must never be deleted merely because they are outside the catalog.
 *
 * down(): forward-only; does not restore legacy grants.
 */
return new class extends Migration
{
    /** @var list<string> */
    private const V1_CATALOG = [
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

        'roles.manage',

        'finance.view',
        'finance.manage',

        'employee.dashboard.view',
        'employee.daily-recap.view',

        'settings.manage', // legacy: no Admin or Owner grant; revoked by revokeV1OutsideMatrix()
    ];

    /** @var list<string> - BI permission prefixes that must remain completely frozen */
    private const BI_PREFIXES = [
        'bi.',
    ];

    /** @var list<list<string>> - Role grant matrix per Revision 4.
     *  Each inner list contains permissions GRANTed to that role.
     *  Order: owner, admin, karyawan, kurir
     */
    private const ROLE_GRANT_MATRIX = [
        // Owner: CRUD master data, laundry.update, finance.manage, business.manage, finance.view
        // Owner does NOT get: system.manage, roles.manage, settings.manage, users.approve
        [
            'dashboard.view',
            'users.view',
            'users.create',
            'users.update',
            'users.delete',

            'services.create',
            'services.update',
            'services.delete',

            'service-times.create',
            'service-times.update',
            'service-times.delete',

            'payment-methods.create',
            'payment-methods.update',
            'payment-methods.delete',

            'orders.create',
            'orders.update',
            'orders.update-status',
            'payments.create',

            'laundry.update',

            'finance.manage',

            'business.manage',

            'finance.view',

            'employee.dashboard.view',
            'employee.daily-recap.view',

            'orders.view',
            'payments.view',
            'services.view',
            'service-times.view',
            'payment-methods.view',
            'delivery.view',
            'reports.view',

            // users.approve remains ungranted — intentionally omitted
        ],

        // Admin: system.manage, roles.manage, finance.view, laundry.view (read-only), orders.delete
        // Admin also gets: employee.dashboard.view, employee.daily-recap.view
        // Admin does NOT get: services.create/update/delete, payment-methods CRUD,
        // orders.create/update/status, payments.create, laundry.update,
        // business.manage, finance.manage
        [
            'dashboard.view',
            'users.view',
            'users.create',
            'users.update',
            'users.delete',

            'system.manage',
            'roles.manage',

            'finance.view',

            'laundry.view',

            'orders.delete',

            'orders.view',
            'payments.view',

            'services.view',
            'service-times.view',
            'payment-methods.view',

            'delivery.view',
            'reports.view',

            'employee.dashboard.view',
            'employee.daily-recap.view',

            // Admin is view-only on master data; no CRUD grants for services/etc.
            // no business.manage, no finance.manage, no laundry.update
        ],

        // Karyawan: operational permissions, laundry.update, delivery mutations
        // Karyawan also gets: employee.dashboard.view, employee.daily-recap.view
        // Karyawan does NOT get: master-data CRUD, reports.view, users.*,
        // system.manage, business.manage, settings.manage
        [
            'dashboard.view',

            'services.view',
            'service-times.view',
            'payment-methods.view',

            'orders.create',
            'orders.update',
            'orders.update-status',

            'payments.create',

            'laundry.update',

            'delivery.view',
            'delivery.assign',
            'delivery.update',
            'delivery.verify',

            'employee.dashboard.view',
            'employee.daily-recap.view',

            // Karyawan does NOT have: services.create/update/delete,
            // payment-methods CRUD, reports.view, users.*,
            // system.manage, business.manage, settings.manage
        ],

        // Kurir: delivery access only
        [
            'dashboard.view',
            'delivery.view',
            'delivery.update',
        ],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            $this->synchronizeV1Catalog();

            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        });
    }

    public function down(): void
    {
        // Forward-only: do not restore legacy or dangerous grants.
        // The V1 catalog synchronization is irreversible by design;
        // running up() again is idempotent and re-applies the contract.
    }

    /**
     * Synchronize the V1 RBAC catalog: create permissions/roles as needed,
     * then grant/revoke according to the approved matrix.
     */
    private function synchronizeV1Catalog(): void
    {
        // 1. Create any missing V1 catalog permissions (idempotent, name-based).
        $this->ensureV1PermissionsExist();

        // 2. Create any missing roles (idempotent).
        $this->ensureV1RolesExist();

        // 3. Grant permissions to roles according to the Revision 4 matrix.
        //    This is idempotent because givePermissionTo/insertOrIgnore is used.
        $this->grantV1Matrix();

        // 4. Revoke any V1 catalog permissions that are NOT supposed to be granted
        //    to a particular role per the matrix. We do this by first collecting
        //    the current grants and then removing any that are outside the matrix
        //    for that role.
        $this->revokeV1OutsideMatrix();

        // 5. Ensure BI permissions are NOT touched — they remain as-is.
        //    (No revocation of bi.* permissions here; they are frozen.)
    }

    /**
     * Create V1 catalog permissions that are missing, using firstOrCreate.
     */
    private function ensureV1PermissionsExist(): void
    {
        foreach (self::V1_CATALOG as $permissionName) {
            \Spatie\Permission\Models\Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }
    }

    /**
     * Create V1 roles that are missing, using firstOrCreate.
     */
    private function ensureV1RolesExist(): void
    {
        foreach (['owner', 'admin', 'karyawan', 'kurir'] as $roleName) {
            \Spatie\Permission\Models\Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }
    }

    /**
     * Grant V1 catalog permissions to roles according to the Revision 4 matrix.
     * This operation is idempotent — givePermissionTo uses insert_or_ignore
     * under the hood (Spatie), and firstOrCreate ensures permissions/roles exist.
     */
    private function grantV1Matrix(): void
    {
        $roleNames = ['owner', 'admin', 'karyawan', 'kurir'];
        $matrix = self::ROLE_GRANT_MATRIX;

        foreach ($roleNames as $index => $roleName) {
            $role = \Spatie\Permission\Models\Role::findByName($roleName, 'web');
            if ($role === null) {
                continue;
            }

            $permissions = $matrix[$index];

            foreach ($permissions as $permName) {
                // Skip if permission is not in the V1 catalog (should not happen
                // as matrix is derived from catalog, but defensive).
                if (!in_array($permName, self::V1_CATALOG, true)) {
                    continue;
                }

                $role->givePermissionTo($permName);
            }
        }
    }

    /**
     * Revoke V1 catalog permissions from roles that should NOT have them
     * per the Revision 4 matrix.
     *
     * Rules:
     * - For each role, determine the "allowed" set from the matrix.
     * - Revoke any V1 catalog permission that is NOT in the allowed set
     *   for that role.
     * - Never revoke BI permissions (they are frozen and outside this logic).
     * - Never delete permission records; only revoke role grants.
     */
    private function revokeV1OutsideMatrix(): void
    {
        $roleNames = ['owner', 'admin', 'karyawan', 'kurir'];
        $matrix = self::ROLE_GRANT_MATRIX;

        foreach ($roleNames as $index => $roleName) {
            $role = \Spatie\Permission\Models\Role::findByName($roleName, 'web');
            if ($role === null) {
                continue;
            }

            $allowed = $matrix[$index];

            // Get current grants for this role, restricted to V1 catalog permissions.
            $currentPermissionNames = $role->permissions
                ->whereIn('name', self::V1_CATALOG)
                ->pluck('name')
                ->all();

            foreach ($currentPermissionNames as $permName) {
                // If this permission is not in the allowed set for this role, revoke it.
                if (!in_array($permName, $allowed, true)) {
                    $role->revokePermissionTo($permName);
                }
            }
        }
    }
};