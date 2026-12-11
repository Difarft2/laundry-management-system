<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Konsolidasi RBAC untuk baseline yang sudah berjalan.
 *
 * Asal kebenaran: kontrak RBAC yang disetujui Owner.
 *
 * 1. Owner/Admin: hanya baca Proses Laundry (laundry.view). Tanpa laundry.update.
 * 2. Karyawan: satu-satunya yang melakukan mutasi Proses Laundry (laundry.update).
 * 3. Mutasi status pengiriman: Karyawan/Kurir (delivery.update). Owner/Admin tidak.
 * 4. Karyawan mengajukan Refund (bi.refunds.request) dan melihatnya (bi.refunds.view);
 *    Owner melihat/menyetujui/menolak/membayar (bi.refunds.view/approve/reject/pay/void)
 *    TANPA bi.refunds.request; Admin & Kurir tidak ada akses Refund sama sekali.
 * 5. Pelanggan operasional (bi.customers.view/manage): Karyawan saja. Owner hanya
 *    mempertahankan bi.customers.review. Admin/Kurir tanpa akses Customers.
 * 6. Menu Pengeluaran (bi.expenses.view/create/manage): Owner saja.
 * 7. Admin tidak memegang bi.audit.view, bi.regions.*, bi.void.manage, atau finance.manage.
 * 8. Finance target (retired) tetap ada sebagai data historis; tidak disentuh.
 *
 * Ini MIGRATION (bukan seeder) sehingga database yang sudah berjalan ikut diperbaiki
 * tanpa mengandalkan seeder yang mungkin tidak dijalankan ulang. Implementasi forward-only:
 * tidak menghapus permission atau grant domain lain.
 *
 * down() tidak merestore grant (keputusan Owner: migration hanya menjaga kontrak).
 */
return new class extends Migration
{
    /** @var list<string> */
    private const REFUND_PERMISSIONS = [
        'bi.refunds.view',
        'bi.refunds.request',
        'bi.refunds.approve',
        'bi.refunds.pay',
        'bi.refunds.reject',
        'bi.refunds.void',
    ];

    /** @var list<string> */
    private const CUSTOMER_PERMISSIONS = [
        'bi.customers.view',
        'bi.customers.manage',
        'bi.customers.review',
    ];

    /** @var list<string> */
    private const EXPENSE_PERMISSIONS = [
        'bi.expenses.view',
        'bi.expenses.create',
        'bi.expenses.manage',
    ];

    /** @var list<string> */
    private const ADMIN_FORBIDDEN = [
        'bi.audit.view',
        'bi.regions.view',
        'bi.regions.manage',
        'bi.void.manage',
        'bi.customers.view',
        'bi.customers.manage',
        'bi.expenses.view',
        'bi.expenses.create',
        'bi.expenses.manage',
        'bi.refunds.view',
        'bi.refunds.request',
        'bi.refunds.approve',
        'bi.refunds.pay',
        'bi.refunds.reject',
        'bi.refunds.void',
    ];

    /** @var list<string> */
    private const KARYAWAN_FORBIDDEN = [
        'bi.refunds.approve',
        'bi.refunds.pay',
        'bi.refunds.reject',
        'bi.refunds.void',
        'bi.customers.review',
        'bi.expenses.manage',
        'bi.expenses.create',
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            // Karyawan: laundry mutasi (Proses Laundry). Owner/Admin read-only.
            $this->grant(['karyawan'], ['laundry.view', 'laundry.update']);

            // Karyawan: request + view Refund; bukan approve/pay.
            $this->grant(['karyawan'], ['bi.refunds.view', 'bi.refunds.request']);
            $this->revoke(['karyawan'], array_values(array_diff(self::REFUND_PERMISSIONS, ['bi.refunds.view', 'bi.refunds.request'])));

            // Owner: kelola Refund, TANPA request. Owner read-only on laundry/delivery.
            $this->grant(['owner'], self::REFUND_PERMISSIONS);
            $this->revoke(['owner'], ['bi.refunds.request']);
            $this->revoke(['owner'], ['laundry.update']);

            // Admin & Kurir: tanpa akses Refund sama sekali.
            $this->revoke(['admin', 'kurir'], self::REFUND_PERMISSIONS);

            // Customers: Karyawan view/manage; Owner hanya review; Admin/Kurir tanpa akses.
            $this->grant(['karyawan'], ['bi.customers.view', 'bi.customers.manage']);
            $this->revoke(['karyawan'], ['bi.customers.review']);
            $this->grant(['owner'], ['bi.customers.review']);
            $this->revoke(['owner'], ['bi.customers.view', 'bi.customers.manage']);
            $this->revoke(['admin', 'kurir'], self::CUSTOMER_PERMISSIONS);

            // Pengeluaran: Owner saja.
            $this->grant(['owner'], self::EXPENSE_PERMISSIONS);
            $this->revoke(['admin', 'kurir', 'karyawan'], self::EXPENSE_PERMISSIONS);

            // Admin: tanpa Audit Log, Regions, void, Customers, Expenses, Refund, finance.manage.
            $this->revoke(['admin'], self::ADMIN_FORBIDDEN);
            $this->revoke(['admin'], ['finance.manage']);

            // Karyawan: tanpa grant yang dilindungi di atas.
            $this->revoke(['karyawan'], self::KARYAWAN_FORBIDDEN);

            // Admin tidak boleh mutasi Proses Laundry (hanya baca).
            $this->revoke(['admin'], ['laundry.update']);

            // Owner tidak boleh mutasi Proses Laundry (hanya baca).
            // Dicabut sekali di blok Owner di atas supaya satu titik canonical
            // per peran dan tidak ada grant berulang yang menimpa revisi.
            $this->revoke(['owner'], ['laundry.update']);
        });

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Forward-only: tidak merestore grant yang sengaja dicabut.
    }

    /**
     * @param  list<string>  $roleNames
     * @param  list<string>  $permissionNames
     */
    private function grant(array $roleNames, array $permissionNames): void
    {
        $permissionIds = $this->permissionIds($permissionNames);
        if ($permissionIds === []) {
            return;
        }

        foreach ($roleNames as $roleName) {
            $roleId = $this->roleId($roleName);
            if ($roleId === null) {
                continue;
            }

            DB::table('role_has_permissions')->insertOrIgnore(
                collect($permissionIds)->map(fn (int $id) => [
                    'role_id' => $roleId,
                    'permission_id' => $id,
                ])->all()
            );
        }
    }

    /**
     * @param  list<string>  $roleNames
     * @param  list<string>  $permissionNames
     */
    private function revoke(array $roleNames, array $permissionNames): void
    {
        $permissionIds = $this->permissionIds($permissionNames);
        if ($permissionIds === []) {
            return;
        }

        foreach ($roleNames as $roleName) {
            $roleId = $this->roleId($roleName);
            if ($roleId === null) {
                continue;
            }

            DB::table('role_has_permissions')
                ->where('role_id', $roleId)
                ->whereIn('permission_id', $permissionIds)
                ->delete();
        }
    }

    private function permissionIds(array $permissionNames): array
    {
        if ($permissionNames === []) {
            return [];
        }

        return DB::table('permissions')
            ->where('guard_name', 'web')
            ->whereIn('name', $permissionNames)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    private function roleId(string $roleName): ?int
    {
        $id = DB::table('roles')
            ->where('guard_name', 'web')
            ->where('name', $roleName)
            ->value('id');

        return $id === null ? null : (int) $id;
    }
};