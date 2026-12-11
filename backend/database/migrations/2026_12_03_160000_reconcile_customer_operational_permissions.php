<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Forward-only reconciliation for the Customer module RBAC.
 *
 * Owner-approved contract:
 * - Customers (operational view + data management): Karyawan only.
 * - Owner/Admin/Kurir: no Customer module access.
 *
 * Exception kept intentionally: `bi.customers.review` (customer mapping
 * review) is a data-governance action that remains Owner-only. It is not part
 * of the operational Customers module.
 *
 * This migration only touches the three customer permission grants below.
 * It never touches business/transaction data. down() is intentionally empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $now = now();

            foreach (['bi.customers.view', 'bi.customers.manage', 'bi.customers.review'] as $permission) {
                DB::table('permissions')->updateOrInsert(
                    ['name' => $permission, 'guard_name' => 'web'],
                    ['updated_at' => $now, 'created_at' => $now]
                );
            }

            $viewManageIds = DB::table('permissions')
                ->whereIn('name', ['bi.customers.view', 'bi.customers.manage'])
                ->pluck('id');
            $reviewIds = DB::table('permissions')
                ->whereIn('name', ['bi.customers.review'])
                ->pluck('id');
            $allCustomerIds = $viewManageIds->merge($reviewIds);

            $karyawanRole = DB::table('roles')->where('name', 'karyawan')->first();
            $ownerRole = DB::table('roles')->where('name', 'owner')->first();
            $adminRole = DB::table('roles')->where('name', 'admin')->first();
            $kurirRole = DB::table('roles')->where('name', 'kurir')->first();

            // Karyawan: operational view + manage (NOT mapping review).
            if ($karyawanRole) {
                foreach ($viewManageIds as $permissionId) {
                    DB::table('role_has_permissions')->updateOrInsert([
                        'role_id' => $karyawanRole->id,
                        'permission_id' => $permissionId,
                    ]);
                }
                DB::table('role_has_permissions')
                    ->where('role_id', $karyawanRole->id)
                    ->whereIn('permission_id', $reviewIds)
                    ->delete();
            }

            // Owner: keeps only mapping review governance.
            if ($ownerRole) {
                DB::table('role_has_permissions')
                    ->where('role_id', $ownerRole->id)
                    ->whereIn('permission_id', $viewManageIds)
                    ->delete();
                foreach ($reviewIds as $permissionId) {
                    DB::table('role_has_permissions')->updateOrInsert([
                        'role_id' => $ownerRole->id,
                        'permission_id' => $permissionId,
                    ]);
                }
            }

            // Admin and Kurir: no Customer module permissions at all.
            foreach ([$adminRole, $kurirRole] as $role) {
                if ($role && $allCustomerIds->isNotEmpty()) {
                    DB::table('role_has_permissions')
                        ->where('role_id', $role->id)
                        ->whereIn('permission_id', $allCustomerIds)
                        ->delete();
                }
            }
        });
    }

    public function down(): void
    {
        // Intentionally empty - forward-only migration (Owner decision).
    }
};
