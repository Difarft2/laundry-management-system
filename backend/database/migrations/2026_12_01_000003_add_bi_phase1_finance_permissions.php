<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * OP-03/P1: Owner full access. A8 (spec v1.0): Admin dapat melihat seluruh
     * laporan keuangan, tetapi tidak mendapat permission aksi finansial secara implisit.
     * Action permissions tetap granular dan diberikan individual oleh Owner.
     *
     * @var list<string>
     */
    private const PERMISSIONS = [
        'bi.finance.dashboard.view',
        'bi.finance.reports.view',
        'bi.finance.transactions.view',
        'bi.finance.cash_in.create',
        'bi.finance.cash_out.create',
        'bi.finance.categories.manage',
        'bi.finance.cash_accounts.manage',
        'bi.finance.opening_balance.create',
        'bi.finance.opening_balance.correct',
        'bi.finance.transfer.create',
        'bi.finance.expense_payment.manage',
        'bi.finance.adjustment.submit',
        'bi.finance.adjustment.approve',
        'bi.finance.legacy.view',
    ];

    /**
     * A8: Admin view-only finance access (all financial reports/transactions).
     *
     * @var list<string>
     */
    private const ADMIN_VIEW_PERMISSIONS = [
        'bi.finance.dashboard.view',
        'bi.finance.reports.view',
        'bi.finance.transactions.view',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $owner = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner->givePermissionTo(self::PERMISSIONS);

        // A8: Admin boleh melihat seluruh laporan keuangan. Aksi finansial tetap
        // granular dan tidak diberikan secara implisit.
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->givePermissionTo(self::ADMIN_VIEW_PERMISSIONS);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $owner = Role::where('name', 'owner')->where('guard_name', 'web')->first();
        if ($owner) {
            $owner->revokePermissionTo(self::PERMISSIONS);
        }

        $admin = Role::where('name', 'admin')->where('guard_name', 'web')->first();
        if ($admin) {
            $admin->revokePermissionTo(self::ADMIN_VIEW_PERMISSIONS);
        }

        // Keep permissions if assigned elsewhere? Safer to remove only these specific unused ones.
        foreach (self::PERMISSIONS as $name) {
            $permission = Permission::where('name', $name)->where('guard_name', 'web')->first();
            if ($permission && $permission->roles()->count() === 0 && $permission->users()->count() === 0) {
                $permission->delete();
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
