<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Forward-only permission fix for refund workflow.
 *
 * Ensures the full set of refund permissions exists (databases that ran an
 * earlier version of the original permission migration may be missing
 * `bi.refunds.pay`, `bi.refunds.reject`, and/or `bi.refunds.void`).
 *
 * Role assignment per Owner-approved RBAC contract:
 * - Karyawan: request and view refund
 * - Owner:    view, approve, reject, pay, void refund (NOT request)
 * - Admin:    NO refund access
 * - Kurir:    NO refund access
 *
 * This migration is additive in intent: it only touches the refund
 * permissions listed below. It does not remove any unrelated role/permission
 * grants and it never touches business or transaction data.
 */
return new class extends Migration
{
    /** @var list<string> */
    private const PERMISSIONS = [
        'bi.refunds.view',
        'bi.refunds.request',
        'bi.refunds.approve',
        'bi.refunds.pay',
        'bi.refunds.reject',
        'bi.refunds.void',
    ];

    /** @var list<string> */
    private const OWNER_PERMISSIONS = [
        'bi.refunds.view',
        'bi.refunds.approve',
        'bi.refunds.pay',
        'bi.refunds.reject',
        'bi.refunds.void',
    ];

    /** @var list<string> */
    private const KARYAWAN_PERMISSIONS = [
        'bi.refunds.view',
        'bi.refunds.request',
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            $now = now();

            // 1. Ensure every refund permission row exists.
            foreach (self::PERMISSIONS as $permission) {
                DB::table('permissions')->updateOrInsert(
                    ['name' => $permission, 'guard_name' => 'web'],
                    ['updated_at' => $now, 'created_at' => $now]
                );
            }

            $refundPermissionIds = DB::table('permissions')
                ->whereIn('name', self::PERMISSIONS)
                ->pluck('id');

            $ownerRole = DB::table('roles')->where('name', 'owner')->first();
            $karyawanRole = DB::table('roles')->where('name', 'karyawan')->first();
            $adminRole = DB::table('roles')->where('name', 'admin')->first();
            $kurirRole = DB::table('roles')->where('name', 'kurir')->first();

            // 2. Owner receives the management refund set (NOT request).
            if ($ownerRole) {
                $this->grant(
                    $ownerRole->id,
                    DB::table('permissions')->whereIn('name', self::OWNER_PERMISSIONS)->pluck('id')
                );
                // Owner must not be able to submit a refund request.
                $this->revoke(
                    $ownerRole->id,
                    DB::table('permissions')
                        ->whereIn('name', ['bi.refunds.request'])
                        ->pluck('id')
                );
            }

            // 3. Karyawan receives request + view only.
            if ($karyawanRole) {
                $this->grant(
                    $karyawanRole->id,
                    DB::table('permissions')->whereIn('name', self::KARYAWAN_PERMISSIONS)->pluck('id')
                );
                // Revoke any refund permission outside the allowed pair.
                $this->revoke(
                    $karyawanRole->id,
                    $refundPermissionIds->diff(
                        DB::table('permissions')->whereIn('name', self::KARYAWAN_PERMISSIONS)->pluck('id')
                    )
                );
            }

            // 4. Admin and Kurir must hold no refund permission at all.
            foreach ([$adminRole, $kurirRole] as $role) {
                if ($role) {
                    $this->revoke($role->id, $refundPermissionIds);
                }
            }
        });
    }

    /**
     * @param  \Illuminate\Support\Collection<int, int|string>  $permissionIds
     */
    private function grant(int|string $roleId, $permissionIds): void
    {
        foreach ($permissionIds as $permissionId) {
            DB::table('role_has_permissions')->updateOrInsert([
                'role_id' => $roleId,
                'permission_id' => $permissionId,
            ]);
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, int|string>  $permissionIds
     */
    private function revoke(int|string $roleId, $permissionIds): void
    {
        if ($permissionIds->isEmpty()) {
            return;
        }

        DB::table('role_has_permissions')
            ->where('role_id', $roleId)
            ->whereIn('permission_id', $permissionIds)
            ->delete();
    }

    public function down(): void
    {
        // Intentionally empty - forward-only migration (Owner decision).
    }
};
