<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Forward-only permission reconciliation for demo readiness.
 * 
 * Owner-approved changes:
 * - Admin tidak lagi memiliki akses Refund, Expense, Audit, Regions.
 * - Karyawan dapat mengajukan refund (bi.refunds.request).
 * - Owner tetap memiliki akses penuh Refund dan Expense.
 *
 * This migration is FORWARD-ONLY: down() intentionally left empty
 * to prevent rollback from re-granting the withdrawn permissions to Admin.
 */
return new class extends Migration
{
    /**
     * Permission names to revoke from Admin role.
     */
    private const ADMIN_PERMISSIONS_TO_REVOKE = [
        'bi.refunds.view',
        'bi.refunds.request',
        'bi.refunds.approve',
        'bi.refunds.pay',
        'bi.refunds.reject',
        'bi.refunds.void',
        'bi.expenses.view',
        'bi.expenses.create',
        'bi.expenses.manage',
        'bi.audit.view',
        'bi.regions.view',
        'bi.regions.manage',
        'bi.customers.view',
        'bi.customers.manage',
        'bi.customers.review',
        'bi.void.manage',
    ];

    /**
     * Permission names to also revoke from Owner (per Owner-approved contract).
     * Admin revocation above covers: refunds, expenses, audit, regions.
     * Owner-specific: refund request and customers view disabled for Owner.
     */
    private const OWNER_PERMISSIONS_TO_REVOKE = [
        'bi.refunds.request',
        'bi.customers.view',
    ];

    /**
     * Permissions to grant to Karyawan role for refund request access.
     */
    private const KARYAWAN_PERMISSIONS_TO_GRANT = [
        'bi.refunds.request',
        'bi.refunds.view',
        'bi.customers.view',
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            // Revoke prohibited permissions from Admin
            $adminRole = DB::table('roles')->where('name', 'admin')->first();
            if ($adminRole) {
                $permissionIds = DB::table('permissions')
                    ->whereIn('name', self::ADMIN_PERMISSIONS_TO_REVOKE)
                    ->where('guard_name', 'web')
                    ->pluck('id');

                if ($permissionIds->isNotEmpty()) {
                    DB::table('role_has_permissions')
                        ->where('role_id', $adminRole->id)
                        ->whereIn('permission_id', $permissionIds)
                        ->delete();
                }
            }

            // Grant refund permissions to Karyawan
            $karyawanRole = DB::table('roles')->where('name', 'karyawan')->first();
            if ($karyawanRole) {
                $permissionIds = DB::table('permissions')
                    ->whereIn('name', self::KARYAWAN_PERMISSIONS_TO_GRANT)
                    ->where('guard_name', 'web')
                    ->pluck('id');

                if ($permissionIds->isNotEmpty()) {
                    foreach ($permissionIds as $permissionId) {
                        $exists = DB::table('role_has_permissions')
                            ->where('role_id', $karyawanRole->id)
                            ->where('permission_id', $permissionId)
                            ->exists();

                        if (!$exists) {
                            DB::table('role_has_permissions')->insert([
                                'role_id' => $karyawanRole->id,
                                'permission_id' => $permissionId,
                            ]);
                        }
                    }
                }
            }

            // Revoke refund request and customers view from Owner (per Owner-approved contract)
            $ownerRole = DB::table('roles')->where('name', 'owner')->first();
            if ($ownerRole) {
                $permissionIds = DB::table('permissions')
                    ->whereIn('name', self::OWNER_PERMISSIONS_TO_REVOKE)
                    ->where('guard_name', 'web')
                    ->pluck('id');

                if ($permissionIds->isNotEmpty()) {
                    DB::table('role_has_permissions')
                        ->where('role_id', $ownerRole->id)
                        ->whereIn('permission_id', $permissionIds)
                        ->delete();
                }
            }
        });
    }

    public function down(): void
    {
        // Intentionally empty - forward-only migration.
        // Do NOT restore permissions to Admin as per owner approval.
    }
};