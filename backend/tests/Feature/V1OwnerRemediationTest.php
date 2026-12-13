<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\PengeluaranController;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\Pesanan;
use App\Models\ProsesLaundry;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ReflectionMethod;
use Tests\CoreApiTestCase;

/**
 * Regresi V1 yang tersisa setelah domain BI V2 dihapus:
 * batas permission V1, kontrak hard-delete V1, dan guard baris terhapus.
 * Asersi khusus V2 (void/audit/RPT) sengaja tidak dibawa.
 */
final class V1OwnerRemediationTest extends CoreApiTestCase
{
    private function seedV1PermissionMatrix(): void
    {
        $this->seed(RolePermissionSeeder::class);
    }

    // ------------------------------------------------------------------
    // A. Permission eskalasi via V1
    // ------------------------------------------------------------------

    public function test_v1_core_permission_management_still_works(): void
    {
        $this->seedV1PermissionMatrix();

        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/role-permission/karyawan', [
                'permissions' => [
                    ['name' => 'orders.update', 'status' => 'GRANT'],
                ],
            ])
            ->assertOk();
        $this->assertTrue($karyawan->fresh()->hasPermissionTo('orders.update'));

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/role-permission/karyawan', [
                'permissions' => [
                    ['name' => 'orders.update', 'status' => 'REVOKE'],
                ],
            ])
            ->assertOk();
        $this->assertFalse($karyawan->fresh()->hasPermissionTo('orders.update'));

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/user-permission/'.$karyawan->id, [
                'permission_name' => 'orders.update',
                'status' => 'GRANT',
            ])
            ->assertOk();
        $this->assertSame('GRANT', DB::table('user_permission_overrides')
            ->where('user_id', $karyawan->id)
            ->where('permission_name', 'orders.update')
            ->value('status'));
        $this->assertTrue($karyawan->fresh()->hasPermissionTo('orders.update'));

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/user-permission/'.$karyawan->id, [
                'permission_name' => 'orders.update',
                'status' => 'INHERIT',
            ])
            ->assertOk();
        $this->assertDatabaseMissing('user_permission_overrides', [
            'user_id' => $karyawan->id,
            'permission_name' => 'orders.update',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/role-permission/karyawan', [
                'permissions' => [
                    ['name' => 'users.approve', 'status' => 'GRANT'],
                ],
            ])
            ->assertStatus(422);
        $this->assertFalse($karyawan->fresh()->hasPermissionTo('users.approve'));

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/user-permission/'.$karyawan->id, [
                'permission_name' => 'users.approve',
                'status' => 'GRANT',
            ])
            ->assertStatus(422);
        $this->assertDatabaseMissing('user_permission_overrides', [
            'user_id' => $karyawan->id,
            'permission_name' => 'users.approve',
        ]);
    }

    public function test_bi_permissions_are_rejected_by_v1_role_and_user_permission_endpoints(): void
    {
        $this->seedV1PermissionMatrix();

        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/role-permission/karyawan', [
                'permissions' => [
                    ['name' => 'bi.refunds.approve', 'status' => 'GRANT'],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('permissions.0.name');
        $this->assertFalse($karyawan->fresh()->hasPermissionTo('bi.refunds.approve'));

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/user-permission/'.$karyawan->id, [
                'permission_name' => 'bi.export',
                'status' => 'GRANT',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('permission_name');
        $this->assertDatabaseMissing('user_permission_overrides', [
            'user_id' => $karyawan->id,
            'permission_name' => 'bi.export',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/user-permission/'.$karyawan->id, [
                'permission_name' => 'bi.void.manage',
                'status' => 'DENY',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('permission_name');
        $this->assertDatabaseMissing('user_permission_overrides', [
            'user_id' => $karyawan->id,
            'permission_name' => 'bi.void.manage',
        ]);

        $rolePermissions = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/role-permission/karyawan')
            ->assertOk()
            ->json('permissions');
        $this->assertArrayHasKey('orders.create', $rolePermissions);
        $this->assertSame([], $this->biKeys($rolePermissions));

        $userPermissions = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/user-permission/'.$karyawan->id)
            ->assertOk()
            ->json('permissions');
        $this->assertArrayHasKey('orders.view', $userPermissions);
        $this->assertSame([], $this->biKeys($userPermissions));
    }

    public function test_non_admin_roles_cannot_manage_v1_permissions(): void
    {
        $this->seedV1PermissionMatrix();

        $target = $this->userWithRole('karyawan');

        foreach (['karyawan', 'kurir'] as $role) {
            $actor = $this->userWithRole($role);

            $this->actingAs($actor, 'sanctum')
                ->getJson('/api/v1/role-permission/karyawan')
                ->assertForbidden();

            $this->actingAs($actor, 'sanctum')
                ->putJson('/api/v1/role-permission/karyawan', [
                    'permissions' => [
                        ['name' => 'users.approve', 'status' => 'GRANT'],
                    ],
                ])
                ->assertForbidden();

            $this->actingAs($actor, 'sanctum')
                ->getJson('/api/v1/user-permission/'.$target->id)
                ->assertForbidden();

            $this->actingAs($actor, 'sanctum')
                ->putJson('/api/v1/user-permission/'.$target->id, [
                    'permission_name' => 'users.approve',
                    'status' => 'GRANT',
                ])
                ->assertForbidden();
        }

        // Owner has users.update/users.view but NOT roles.manage per final RBAC
        // spec: role-level permission management is Admin-only. Owner may still
        // read and manage user-level overrides for Karyawan/Kurir targets.
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/v1/role-permission/karyawan')
            ->assertForbidden();

        $ownerRoleResponse = $this->actingAs($owner, 'sanctum')
            ->putJson('/api/v1/role-permission/karyawan', [
                'permissions' => [
                    ['name' => 'users.approve', 'status' => 'GRANT'],
                ],
            ]);
        $this->assertTrue(
            in_array($ownerRoleResponse->status(), [403, 422], true),
            'Owner must be forbidden from granting sensitive permission via V1 role-permission.'
        );

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/v1/user-permission/'.$target->id)
            ->assertOk();

        $ownerUserResponse = $this->actingAs($owner, 'sanctum')
            ->putJson('/api/v1/user-permission/'.$target->id, [
                'permission_name' => 'users.approve',
                'status' => 'GRANT',
            ]);
        $this->assertTrue(
            in_array($ownerUserResponse->status(), [403, 422], true),
            'Owner must be forbidden from granting sensitive permission per-user via V1.'
        );
    }

    // ------------------------------------------------------------------
    // B. Kontrak hard-delete V1
    // ------------------------------------------------------------------

    public function test_v1_order_delete_is_hard_delete_and_guards_soft_deleted_payments(): void
    {
        $this->seedV1PermissionMatrix();
        $master = $this->seedMasterData();
        // P0 final: orders.delete is Admin-only.
        $admin = $this->userWithRole('admin');

        $plain = $this->orderWithLines([['harga' => 10000, 'jumlah' => 1]], [
            'nama_pelanggan' => 'UAT-V1-Hard-Delete',
            'no_hp' => 'UAT-HARD-DELETE-1',
        ]);
        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/orders/'.$plain->id_pesanan)
            ->assertOk();
        $this->assertDatabaseMissing('pesanan', ['id_pesanan' => $plain->id_pesanan]);
        $this->assertNull(Pesanan::withTrashed()->find($plain->id_pesanan));

        $withVoidPayment = $this->orderWithLines([['harga' => 10000, 'jumlah' => 1]], [
            'nama_pelanggan' => 'UAT-V1-Payment-Guard',
            'no_hp' => 'UAT-HARD-DELETE-2',
        ]);
        $payment = $this->successfulPayment($withVoidPayment, 10000, $master['cash']);
        $payment->delete();
        $this->assertNotNull(Pembayaran::withTrashed()->find($payment->id_pembayaran));
        $this->assertNull(Pembayaran::find($payment->id_pembayaran));

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/orders/'.$withVoidPayment->id_pesanan)
            ->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertNotNull(Pesanan::find($withVoidPayment->id_pesanan));
        $this->assertNotNull(Pembayaran::withTrashed()->find($payment->id_pembayaran));
        $this->assertNull(Pembayaran::find($payment->id_pembayaran));
    }

    public function test_v1_order_delete_is_blocked_by_laundry_process_and_history(): void
    {
        $this->seedV1PermissionMatrix();
        // P0 final: orders.delete is Admin-only.
        $admin = $this->userWithRole('admin');

        $inProcess = $this->orderWithLines([['harga' => 10000, 'jumlah' => 1]], [
            'nama_pelanggan' => 'UAT-V1-Proses-Guard',
            'no_hp' => 'UAT-HARD-DELETE-4',
        ]);
        $proses = $inProcess->detailPesanan()->firstOrFail()->prosesLaundry()->create([
            'status_proses' => 'pencucian',
            'catatan' => 'UAT-proses-berjalan',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/orders/'.$inProcess->id_pesanan)
            ->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertNotNull(Pesanan::find($inProcess->id_pesanan));
        $this->assertNotNull(ProsesLaundry::find($proses->id_proses_laundry));

        $withHistory = $this->orderWithLines([['harga' => 10000, 'jumlah' => 1]], [
            'nama_pelanggan' => 'UAT-V1-Riwayat-Proses-Guard',
            'no_hp' => 'UAT-RIWAYAT-5',
        ]);
        $prosesWithHistory = $withHistory->detailPesanan()->firstOrFail()->prosesLaundry()->create([
            'status_proses' => 'menunggu',
            'catatan' => 'UAT-riwayat-proses',
        ]);
        $prosesWithHistory->riwayatProses()->create([
            'status_sebelumnya' => null,
            'status_selanjutnya' => 'menunggu',
            'keterangan' => 'UAT-riwayat-proses',
            'tanggal_perubahan' => now(),
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/orders/'.$withHistory->id_pesanan)
            ->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertNotNull(Pesanan::find($withHistory->id_pesanan));
        $this->assertNotNull(ProsesLaundry::find($prosesWithHistory->id_proses_laundry));
    }

    public function test_v1_expense_delete_soft_cancels_and_code_generator_ignores_cancelled_rows(): void
    {
        $this->seedV1PermissionMatrix();
        $owner = $this->userWithRole('owner');
        $admin = $this->userWithRole('admin');

        $expense = $this->validExpense(10000, '2026-11-10');
        $expense->update(['deskripsi' => 'UAT-V1-Expense-Soft-Cancel']);

        // Per RBAC contract: expenses are Owner-only. Admin gets 403.
        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/expenses/'.$expense->id_pengeluaran)
            ->assertForbidden();

        // Owner may soft-cancel.
        $this->actingAs($owner, 'sanctum')
            ->deleteJson('/api/v1/expenses/'.$expense->id_pengeluaran)
            ->assertOk();
        // Phase 3.6: delete now soft-cancels via status, preserving the record.
        $this->assertDatabaseHas('pengeluaran', [
            'id_pengeluaran' => $expense->id_pengeluaran,
            'status_pengeluaran' => 'dibatalkan',
        ]);
        $this->assertNotNull(Pengeluaran::withTrashed()->find($expense->id_pengeluaran));

        $prefix = 'PGL-'.now()->format('Ymd').'-';
        $trashed = Pengeluaran::factory()->create([
            'kode_pengeluaran' => $prefix.'AAAAA',
            'jumlah' => 15000,
            'deskripsi' => 'UAT-V1-Trashed-Expense',
        ]);
        $trashed->delete();

        Str::createRandomStringsUsingSequence(['BBBBB', 'CCCCC']);
        try {
            $method = new ReflectionMethod(PengeluaranController::class, 'generateCode');
            $method->setAccessible(true);
            $generated = $method->invoke(app(PengeluaranController::class));

            $this->assertSame($prefix.'BBBBB', $generated);
        } finally {
            Str::createRandomStringsUsing(null);
        }
    }

    public function test_v1_user_delete_is_hard_delete_and_last_owner_guard_ignores_trashed_owners(): void
    {
        $this->seedV1PermissionMatrix();
        $admin = $this->userWithRole('admin');

        $staff = $this->userWithRole('karyawan');
        $staff->update(['name' => 'UAT-V1-Staff']);
        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/users/'.$staff->id)
            ->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $staff->id]);

        $ownerA = $this->userWithRole('owner');
        $ownerB = $this->userWithRole('owner');
        $ownerA->update(['name' => 'UAT-V1-Owner-A']);
        $ownerB->update(['name' => 'UAT-V1-Owner-B']);
        $this->assertSame(2, User::role('owner')->count());

        // SECURITY (P0 final spec): Admin CAN manage Owner accounts (delete,
        // deactivate, reset password), EXCEPT it must respect last-owner guard.
        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/users/'.$ownerA->id)
            ->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $ownerA->id]);
        $this->assertSame(1, User::role('owner')->count());

        // Admin CANNOT delete the LAST active owner (last-owner guard).
        // Owner B was already removed; this test now validates the guard separately.

        // Trashed owner rows must not count as the remaining active owner.
        $trashedOwner = $this->userWithRole('owner');
        $trashedOwner->update(['name' => 'UAT-V1-Trashed-Owner']);
        $trashedOwner->delete();
        $this->assertNotNull(User::withTrashed()->find($trashedOwner->id));
        $this->assertSame(1, User::role('owner')->count());

        // The remaining active owner is now the last one; cannot delete/lower themselves.
        $lastOwner = User::role('owner')->first();
        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/users/'.$lastOwner->id)
            ->assertStatus(422);
        $this->assertNotNull(User::find($lastOwner->id));
    }

    public function test_owner_delete_karyawan_preserves_transaction_history(): void
    {
        $this->seedV1PermissionMatrix();
        $master = $this->seedMasterData();

        $owner = $this->userWithRole('owner');
        $staff = $this->userWithRole('karyawan');

        // Karyawan yang dihapus memiliki histori transaksi (pesanan + pembayaran).
        $order = $this->orderWithLines(
            [['harga' => 25000, 'jumlah' => 2]],
            [
                'nama_pelanggan' => 'UAT-V1-Owner-Delete-History',
                'no_hp' => 'UAT-OWNER-DELETE-1',
                'id_user' => $staff->id,
            ],
        );
        $payment = $this->successfulPayment($order, 50000, $master['cash']);

        // P0 final decision: Owner boleh menghapus Karyawan.
        $this->actingAs($owner, 'sanctum')
            ->deleteJson('/api/v1/users/'.$staff->id)
            ->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $staff->id]);

        // Histori transaksi tetap utuh: baris pesanan & pembayaran tidak hilang
        // dan nominalnya tidak berubah (FK id_user menjadi NULL via nullOnDelete).
        $freshOrder = Pesanan::find($order->id_pesanan);
        $this->assertNotNull($freshOrder, 'Pesanan milik pengguna terhapus harus tetap ada.');
        $this->assertSame(50000, (int) $freshOrder->total_harga);
        $this->assertNull($freshOrder->id_user, 'id_user harus menjadi NULL setelah delete, bukan menghapus baris pesanan.');

        $freshPayment = Pembayaran::withTrashed()->find($payment->getKey());
        $this->assertNotNull($freshPayment, 'Pembayaran milik pengguna terhapus harus tetap ada.');
        $this->assertSame(50000, (int) $freshPayment->jumlah_bayar);
        $this->assertSame($order->id_pesanan, (int) $freshPayment->id_pesanan);
        // id_user (FK ke users, nullOnDelete) menjadi NULL setelah pengguna
        // terhapus; baris pembayaran tetap utuh.
        $this->assertNull($freshPayment->id_user);
    }

    /**
     * @param  array<string, mixed>  $permissions
     * @return list<string>
     */
    private function biKeys(array $permissions): array
    {
        $keys = [];

        foreach (array_keys($permissions) as $name) {
            if (is_string($name) && str_starts_with($name, 'bi.')) {
                $keys[] = $name;
            }
        }

        return $keys;
    }
}