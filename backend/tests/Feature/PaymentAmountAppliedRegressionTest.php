<?php

namespace Tests\Feature;

use App\Models\Layanan;
use App\Models\MetodePembayaran;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Database\Seeders\RolePermissionSeeder;
use Tests\CoreApiTestCase;

/**
 * P1 regression mandiri: pembayaran V1 langsung (cara_bayar=now) berhasil
 * WAJIB mengisi amount_applied/amount_received/change_amount/status/sumber/
 * is_latest_attempt sesuai aturan existing; amount_applied <= outstanding;
 * tidak pembayaran ganda; total konsisten; transaksi atomik.
 */
final class PaymentAmountAppliedRegressionTest extends CoreApiTestCase
{
    private const HARGA = 100000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setClock('2026-11-29 08:00:00');
        $this->seedMasterData();
        $this->seed(RolePermissionSeeder::class);
    }

    private function karyawan()
    {
        return $this->userWithRole('karyawan');
    }

    private function layanan(): Layanan
    {
        return Layanan::factory()->create([
            'harga' => self::HARGA,
            'is_active' => true,
            'jenis_layanan' => 'satuan',
        ]);
    }

    private function cash(): MetodePembayaran
    {
        return MetodePembayaran::query()->where('kode', 'tunai')->firstOrFail();
    }

    private function transfer(): MetodePembayaran
    {
        return MetodePembayaran::query()->where('kode', 'transfer_bank')->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function payload(Layanan $layanan, MetodePembayaran $metode, int $jumlahBayar, string $status = 'berhasil'): array
    {
        return [
            'nama_pelanggan' => 'Pelanggan P1',
            'no_hp' => '081200000000',
            'tanggal_masuk' => '2026-11-29 08:00:00',
            'detail_pesanan' => [['id_layanan' => $layanan->id_layanan, 'jumlah' => 1]],
            'cara_bayar' => 'now',
            'id_metode_pembayaran' => $metode->id_metode_pembayaran,
            'jumlah_bayar' => $jumlahBayar,
            'status_pembayaran' => $status,
        ];
    }

    public function test_cash_full_payment_success_sets_amount_applied_received_change_consistently(): void
    {
        $order = $this->actingAs($this->karyawan(), 'sanctum')
            ->postJson('/api/v1/orders', $this->payload($this->layanan(), $this->cash(), self::HARGA))
            ->assertCreated();

        $pesanan = Pesanan::findOrFail($order->json('data.id_pesanan'));
        $payments = Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->get();

        $this->assertCount(1, $payments, 'tidak pembayaran ganda');
        $p = $payments->first();
        $this->assertSame('berhasil', $p->status_pembayaran);
        $this->assertMoney(self::HARGA, $p->amount_applied);
        $this->assertMoney(self::HARGA, $p->amount_received);
        $this->assertMoney(0, $p->change_amount);
        $this->assertMoney(self::HARGA, $p->jumlah_bayar);
        $this->assertSame('pelunasan', $p->jenis_pembayaran);
        $this->assertSame('v1', $p->sumber);
        $this->assertTrue((bool) $p->is_latest_attempt);
        // total_terbayar konsisten (berhasil) vs amount_applied
        $this->assertMoney(self::HARGA, (float) $payments->where('status_pembayaran')->sum('jumlah_bayar'));
        $this->assertMoney(self::HARGA, (float) $payments->where('status_pembayaran')->sum('amount_applied'));
    }

    public function test_cash_with_change_amount_applied_capped_at_outstanding(): void
    {
        $order = $this->actingAs($this->karyawan(), 'sanctum')
            ->postJson('/api/v1/orders', $this->payload($this->layanan(), $this->cash(), self::HARGA + 25000))
            ->assertCreated();

        $p = Pembayaran::where('id_pesanan', $order->json('data.id_pesanan'))->sole();
        $this->assertMoney(self::HARGA, $p->amount_applied);
        $this->assertMoney(self::HARGA + 25000, $p->amount_received);
        $this->assertMoney(25000, $p->change_amount);
        $this->assertSame('pelunasan', $p->jenis_pembayaran);
    }

    public function test_non_cash_full_payment_success_sets_amount_applied_no_change(): void
    {
        $order = $this->actingAs($this->karyawan(), 'sanctum')
            ->postJson('/api/v1/orders', $this->payload($this->layanan(), $this->transfer(), self::HARGA))
            ->assertCreated();

        $p = Pembayaran::where('id_pesanan', $order->json('data.id_pesanan'))->sole();
        $this->assertSame('berhasil', $p->status_pembayaran);
        $this->assertMoney(self::HARGA, $p->amount_applied);
        $this->assertMoney(self::HARGA, $p->amount_received);
        $this->assertMoney(0, $p->change_amount);
        $this->assertSame('pelunasan', $p->jenis_pembayaran);
        $this->assertSame('v1', $p->sumber);
        $this->assertTrue((bool) $p->is_latest_attempt);
    }

    public function test_dp_applies_only_paid_nominal_and_marks_dp(): void
    {
        $dp = 40000;
        $order = $this->actingAs($this->karyawan(), 'sanctum')
            ->postJson('/api/v1/orders', $this->payload($this->layanan(), $this->cash(), $dp))
            ->assertCreated();

        $pesanan = Pesanan::findOrFail($order->json('data.id_pesanan'));
        $p = Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->sole();
        $this->assertSame('berhasil', $p->status_pembayaran);
        $this->assertMoney($dp, $p->amount_applied);
        $this->assertMoney($dp, $p->amount_received);
        $this->assertSame('dp', $p->jenis_pembayaran);
        $this->assertMoney($dp, (float) Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->where('status_pembayaran', 'berhasil')->sum('amount_applied'));
        // sisa tagihan = total - applied
        $this->assertMoney(self::HARGA - $dp, self::HARGA - (float) Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->where('status_pembayaran', 'berhasil')->sum('amount_applied'));
    }

    public function test_pelunasan_applied_does_not_exceed_outstanding_total(): void
    {
        $order = $this->actingAs($this->karyawan(), 'sanctum')
            ->postJson('/api/v1/orders', $this->payload($this->layanan(), $this->transfer(), self::HARGA * 5))
            ->assertCreated();

        $p = Pembayaran::where('id_pesanan', $order->json('data.id_pesanan'))->sole();
        $this->assertMoney(self::HARGA, $p->amount_applied);
        $this->assertSame('pelunasan', $p->jenis_pembayaran);
        $applied = (float) Pembayaran::where('id_pesanan', $order->json('data.id_pesanan'))->where('status_pembayaran', 'berhasil')->sum('amount_applied');
        $this->assertMoney(self::HARGA, $applied);
    }

    public function test_pending_payment_is_not_counted_as_active_applied(): void
    {
        $order = $this->actingAs($this->karyawan())
            ->postJson('/api/v1/orders', $this->payload($this->layanan(), $this->transfer(), self::HARGA, 'pending'))
            ->assertCreated();

        $p = Pembayaran::where('id_pesanan', $order->json('data.id_pesanan'))->sole();
        $this->assertSame('menunggu', $p->status_pembayaran);
        $this->assertMoney(0, $p->amount_applied);
        $this->assertMoney(0, $p->amount_received);
        $this->assertMoney(0, (float) Pembayaran::where('id_pesanan', $order->json('data.id_pesanan'))->where('status_pembayaran', 'berhasil')->sum('amount_applied'));
    }

    public function test_no_double_payment_created_for_single_order_creation(): void
    {
        $order = $this->actingAs($this->karyawan(), 'sanctum')
            ->postJson('/api/v1/orders', $this->payload($this->layanan(), $this->cash(), self::HARGA))
            ->assertCreated();

        $id = $order->json('data.id_pesanan');
        $this->assertSame(1, Pembayaran::where('id_pesanan', $id)->count());
        $this->assertMoney(self::HARGA, (float) Pembayaran::where('id_pesanan', $id)->sum('amount_applied'));
    }

}
