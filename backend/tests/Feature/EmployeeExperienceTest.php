<?php

namespace Tests\Feature;

use App\Models\AntarJemput;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Database\Seeders\RolePermissionSeeder;
use Tests\CoreApiTestCase;

/**
 * Employee Experience: dashboard karyawan + rekap harian.
 *
 * Fokus: agregasi, tanggal, status pembayaran, pencarian lintas riwayat,
 * dan otorisasi back-end (bukan sekadar menyembunyikan menu).
 */
final class EmployeeExperienceTest extends CoreApiTestCase
{
    private function seedRoles(): void
    {
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_dashboard_metrics_aggregate_today_activity(): void
    {
        $this->setClock('2026-12-07 10:00:00');
        $master = $this->seedMasterData();
        $this->seedRoles();
        $karyawan = $this->userWithRole('karyawan');

        // Masuk hari ini.
        $this->orderWithLines([['harga' => 10000, 'jumlah' => 2]], [
            'tanggal_masuk' => '2026-12-07 08:00:00',
            'status_pesanan' => 'menunggu',
        ]);

        // Selesai hari ini (dibuat lama) dan lunas.
        $done = $this->orderWithLines([['harga' => 10000, 'jumlah' => 3]], [
            'tanggal_masuk' => '2026-12-01 08:00:00',
            'tanggal_selesai' => '2026-12-07 09:00:00',
            'status_pesanan' => 'selesai',
        ]);
        $this->successfulPayment($done, 30000, $master['cash'], 30000);

        // Aktif tapi dibuat lama (beban hari ini tetap terhitung).
        $this->orderWithLines([['harga' => 10000, 'jumlah' => 1]], [
            'tanggal_masuk' => '2026-11-20 08:00:00',
            'status_pesanan' => 'diproses',
        ]);

        $response = $this->actingAs($karyawan, 'sanctum')->getJson('/api/v1/employee/dashboard');
        $response->assertOk();

        $data = $response->json('data');
        $this->assertSame('2026-12-07', $data['date']);
        $this->assertSame(1, $data['orders_in_today']);
        $this->assertSame(1, $data['orders_done_today']);
        // menunggu + diproses (selesai tidak termasuk).
        $this->assertSame(2, $data['active_order_burden']);
        $this->assertSame(30000.0, (float) $data['cash_in_today']);
        // menunggu + diproses belum lunas; pesanan selesai sudah lunas.
        $this->assertSame(2, $data['payment_attention']);
    }

    public function test_only_successful_non_void_payments_counted_and_amount_applied_used(): void
    {
        $this->setClock('2026-12-07 10:00:00');
        $master = $this->seedMasterData();
        $this->seedRoles();
        $karyawan = $this->userWithRole('karyawan');

        $order = $this->orderWithLines([['harga' => 10000, 'jumlah' => 10]]); // 100000

        // jumlah_bayar 150000 tapi amount_applied 100000 -> yang dihitung 100000.
        $this->successfulPayment($order, 100000, $master['transfer'], 150000);

        // is_latest_attempt=0 dan sumber v2 tetap dihitung (kita dilarang memfilternya).
        Pembayaran::factory()->create([
            'id_pesanan' => $order->id_pesanan,
            'id_metode_pembayaran' => $master['cash']->id_metode_pembayaran,
            'kode_metode' => 'tunai',
            'status_pembayaran' => 'berhasil',
            'jumlah_bayar' => 5000,
            'amount_received' => 5000,
            'amount_applied' => 5000,
            'is_latest_attempt' => 0,
            'sumber' => 'v2',
            'tanggal_pembayaran' => now(),
        ]);

        // Void -> diabaikan.
        Pembayaran::factory()->create([
            'id_pesanan' => $order->id_pesanan,
            'id_metode_pembayaran' => $master['cash']->id_metode_pembayaran,
            'status_pembayaran' => 'berhasil',
            'jumlah_bayar' => 99999,
            'amount_applied' => 99999,
            'void_at' => now(),
            'tanggal_pembayaran' => now(),
        ]);

        // Terhapus -> diabaikan.
        $deleted = Pembayaran::factory()->create([
            'id_pesanan' => $order->id_pesanan,
            'id_metode_pembayaran' => $master['cash']->id_metode_pembayaran,
            'status_pembayaran' => 'berhasil',
            'jumlah_bayar' => 88888,
            'amount_applied' => 88888,
            'tanggal_pembayaran' => now(),
        ]);
        $deleted->delete();

        $response = $this->actingAs($karyawan, 'sanctum')->getJson('/api/v1/employee/dashboard');
        $response->assertOk();

        $this->assertMoney(105000, $response->json('data.cash_in_today'));
    }

    public function test_daily_recap_separates_orders_and_payments_by_own_dates(): void
    {
        $this->setClock('2026-12-07 12:00:00');
        $master = $this->seedMasterData();
        $this->seedRoles();
        $owner = $this->userWithRole('owner');

        // Belum lunas: dibuat hari ini, dibayar sebagian.
        $partial = $this->orderWithLines([['harga' => 10000, 'jumlah' => 10]], [
            'tanggal_masuk' => '2026-12-07 09:00:00',
            'nama_pelanggan' => 'Pelanggan Parsial',
        ]);
        $this->successfulPayment($partial, 40000, $master['cash'], 40000);

        // Belum bayar: dibuat hari ini.
        $this->orderWithLines([['harga' => 10000, 'jumlah' => 1]], [
            'tanggal_masuk' => '2026-12-07 10:00:00',
            'nama_pelanggan' => 'Pelanggan Nol',
        ]);

        // Lunas: dibuat hari ini.
        $full = $this->orderWithLines([['harga' => 10000, 'jumlah' => 2]], [
            'tanggal_masuk' => '2026-12-07 11:00:00',
            'nama_pelanggan' => 'Pelanggan Lunas',
        ]);
        $this->successfulPayment($full, 20000, $master['qris'], 20000);

        // Dibuat kemarin, dibayar hari ini -> hanya muncul di bagian pembayaran.
        $yesterday = $this->orderWithLines([['harga' => 10000, 'jumlah' => 5]], [
            'tanggal_masuk' => '2026-12-06 09:00:00',
            'nama_pelanggan' => 'Pelanggan Kemarin',
        ]);
        $this->successfulPayment($yesterday, 50000, $master['transfer'], 50000);

        $response = $this->actingAs($owner, 'sanctum')
            ->getJson('/api/v1/employee/daily-recap?date=2026-12-07');
        $response->assertOk();

        $orders = $response->json('data.orders');
        $payments = $response->json('data.payments');

        // Bagian pesanan: hanya yang dibuat tanggal 2026-12-07.
        $this->assertSame(3, $orders['count']);
        $this->assertSame(1, $orders['status_counts']['belum_bayar']);
        $this->assertSame(1, $orders['status_counts']['belum_lunas']);
        $this->assertSame(1, $orders['status_counts']['lunas']);
        $this->assertMoney(130000, $orders['total_tagihan']);
        $this->assertMoney(60000, $orders['total_dibayar']);
        $this->assertMoney(70000, $orders['total_sisa']);

        $first = $orders['items'][0];
        foreach (['nama_pelanggan', 'kode_pesanan', 'total_tagihan', 'jumlah_dibayar', 'sisa_tagihan'] as $key) {
            $this->assertArrayHasKey($key, $first);
        }

        // Bagian pembayaran: hanya penerimaan tanggal 2026-12-07.
        $this->assertSame(3, $payments['count']);
        $this->assertMoney(110000, $payments['total_penerimaan']);
        $this->assertCount(3, $payments['methods']);
        $this->assertArrayHasKey('nama_pelanggan', $payments['items'][0]);
        $this->assertArrayHasKey('kode_pesanan', $payments['items'][0]);
    }

    public function test_daily_recap_defaults_to_today_and_rejects_bad_date(): void
    {
        $this->setClock('2026-12-07 12:00:00');
        $this->seedMasterData();
        $this->seedRoles();
        $karyawan = $this->userWithRole('karyawan');

        $response = $this->actingAs($karyawan, 'sanctum')->getJson('/api/v1/employee/daily-recap');
        $response->assertOk();
        $this->assertSame('2026-12-07', $response->json('data.date'));

        $this->actingAs($karyawan, 'sanctum')
            ->getJson('/api/v1/employee/daily-recap?date=07-12-2026')
            ->assertStatus(422);
    }

    public function test_employee_endpoints_enforce_backend_authorization(): void
    {
        $this->seedRoles();

        // Tanpa login.
        $this->getJson('/api/v1/employee/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/employee/daily-recap')->assertUnauthorized();

        // Kurir tidak punya permission Employee Experience.
        $kurir = $this->userWithRole('kurir');
        $this->actingAs($kurir, 'sanctum')->getJson('/api/v1/employee/dashboard')->assertForbidden();
        $this->actingAs($kurir, 'sanctum')->getJson('/api/v1/employee/daily-recap')->assertForbidden();

        // Owner, Admin, Karyawan diizinkan pada endpoints baca.
        foreach (['owner', 'admin', 'karyawan'] as $role) {
            $user = $this->userWithRole($role);
            $this->actingAs($user, 'sanctum')->getJson('/api/v1/employee/dashboard')->assertOk();
            $this->actingAs($user, 'sanctum')->getJson('/api/v1/employee/daily-recap')->assertOk();
        }
    }

    public function test_daily_recap_export_is_admin_and_owner_only(): void
    {
        $this->seedRoles();
        $today = now()->toDateString();

        // P0 final: finance.view diberikan ke Admin dan Owner; Karyawan/Kurir
        // tidak punya akses export.
        foreach (['karyawan', 'kurir'] as $role) {
            $user = $this->userWithRole($role);
            $this->actingAs($user, 'sanctum')
                ->get("/api/v1/employee/daily-recap/export?date={$today}")
                ->assertForbidden();
        }

        // Owner dan Admin diizinkan (finance.view).
        $owner = $this->userWithRole('owner');
        $this->actingAs($owner, 'sanctum')
            ->get("/api/v1/employee/daily-recap/export?date={$today}")
            ->assertOk();

        $admin = $this->userWithRole('admin');
        $this->actingAs($admin, 'sanctum')
            ->get("/api/v1/employee/daily-recap/export?date={$today}")
            ->assertOk();
    }

    public function test_order_search_reaches_full_history_and_include_active_preserves_active_orders(): void
    {
        $this->setClock('2026-12-07 10:00:00');
        $this->seedMasterData();
        $this->seedRoles();
        $karyawan = $this->userWithRole('karyawan');

        $active = $this->orderWithLines([['harga' => 10000, 'jumlah' => 1]], [
            'kode_pesanan' => 'PO-ACTIVE-OLD',
            'tanggal_masuk' => '2026-11-01 08:00:00',
            'status_pesanan' => 'diproses',
        ]);
        $finished = $this->orderWithLines([['harga' => 10000, 'jumlah' => 1]], [
            'kode_pesanan' => 'PO-DONE-OLD',
            'tanggal_masuk' => '2026-11-01 08:00:00',
            'status_pesanan' => 'selesai',
        ]);
        $cancelled = $this->orderWithLines([['harga' => 10000, 'jumlah' => 1]], [
            'kode_pesanan' => 'PO-CANCELLED-OLD',
            'tanggal_masuk' => '2026-11-01 09:00:00',
            'status_pesanan' => 'dibatalkan',
        ]);

        // Rentang Desember: tanpa include_active keduanya di luar rentang.
        $plain = $this->actingAs($karyawan, 'sanctum')->getJson(
            '/api/v1/orders?tanggal_mulai=2026-12-01&tanggal_selesai=2026-12-07'
        );
        $plain->assertOk();
        $plainCodes = collect($plain->json('data'))->pluck('kode_pesanan');
        $this->assertNotContains('PO-ACTIVE-OLD', $plainCodes);

        // include_active: pesanan aktif tetap muncul, yang selesai/batal tidak.
        $withActive = $this->actingAs($karyawan, 'sanctum')->getJson(
            '/api/v1/orders?tanggal_mulai=2026-12-01&tanggal_selesai=2026-12-07&include_active=1'
        );
        $withActive->assertOk();
        $codes = collect($withActive->json('data'))->pluck('kode_pesanan');
        $this->assertContains($active->kode_pesanan, $codes);
        $this->assertNotContains($finished->kode_pesanan, $codes);
        $this->assertNotContains($cancelled->kode_pesanan, $codes);

        // Pencarian menjangkau seluruh riwayat (tanpa batas tanggal).
        $search = $this->actingAs($karyawan, 'sanctum')->getJson('/api/v1/orders?search=PO-DONE-OLD');
        $search->assertOk();
        $this->assertContains($finished->kode_pesanan, collect($search->json('data'))->pluck('kode_pesanan'));
    }

    public function test_delivery_task_list_include_active_preserves_active_tasks(): void
    {
        $this->setClock('2026-12-07 10:00:00');
        $this->seedMasterData();
        $this->seedRoles();
        $owner = $this->userWithRole('owner');

        $order = $this->orderWithLines([['harga' => 10000, 'jumlah' => 1]], ['tanggal_masuk' => '2026-11-01 08:00:00']);

        AntarJemput::create([
            'id_pesanan' => $order->id_pesanan,
            'jenis_antar_jemput' => 'penjemputan',
            'status_antar_jemput' => 'menuju_lokasi',
            'alamat_tujuan' => 'Jl. Lama',
            'jadwal' => '2026-11-01 08:00:00',
        ]);
        AntarJemput::create([
            'id_pesanan' => $order->id_pesanan,
            'jenis_antar_jemput' => 'pengantaran',
            'status_antar_jemput' => 'selesai',
            'alamat_tujuan' => 'Jl. Lama',
            'jadwal' => '2026-11-01 08:00:00',
        ]);

        $plain = $this->actingAs($owner, 'sanctum')->getJson(
            '/api/v1/delivery-tasks?tanggal_mulai=2026-12-01&tanggal_selesai=2026-12-07'
        );
        $plain->assertOk();
        $this->assertCount(0, $plain->json('data'));

        $withActive = $this->actingAs($owner, 'sanctum')->getJson(
            '/api/v1/delivery-tasks?tanggal_mulai=2026-12-01&tanggal_selesai=2026-12-07&include_active=1'
        );
        $withActive->assertOk();
        $statuses = collect($withActive->json('data'))->pluck('status_antar_jemput');
        $this->assertContains('menuju_lokasi', $statuses);
        $this->assertNotContains('selesai', $statuses);
    }
}
