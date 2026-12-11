<?php

namespace Tests;

use App\Models\DetailPesanan;
use App\Models\Layanan;
use App\Models\MetodePembayaran;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\Pesanan;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Base test untuk permukaan Core V1 setelah domain BI V2 dihapus.
 * Hanya memakai model core; tidak menyentuh namespace V2.
 */
abstract class CoreApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    protected function setClock(string $moment): CarbonImmutable
    {
        $clock = CarbonImmutable::parse($moment, 'Asia/Jakarta');
        Carbon::setTestNow($clock->setTimezone(config('app.timezone')));

        return $clock;
    }

    protected function userWithRole(string $role): User
    {
        $user = User::factory()->create([
            'name' => ucfirst($role).' User',
            'status' => 'active',
        ]);
        $user->assignRole($role);

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    protected function seedMasterData(): array
    {
        return [
            'cash' => MetodePembayaran::factory()->cash()->create(),
            'transfer' => MetodePembayaran::factory()->transfer()->create(),
            'qris' => MetodePembayaran::factory()->qris()->create(),
            'layanan' => Layanan::factory()->create(['harga' => 10000]),
        ];
    }

    protected function assertMoney(float|int|string $expected, float|int|string $actual): void
    {
        $this->assertSame(number_format((float) $expected, 2, '.', ''), number_format((float) $actual, 2, '.', ''));
    }

    /**
     * @param  list<array{harga: float, jumlah: float, satuan?: string}>  $lines
     * @param  array<string, mixed>  $overrides
     */
    protected function orderWithLines(array $lines, array $overrides = []): Pesanan
    {
        $subtotal = 0.0;

        foreach ($lines as $line) {
            $subtotal += round((float) $line['harga'] * (float) $line['jumlah'], 2);
        }

        $discount = (float) ($overrides['diskon'] ?? 0);
        $attributes = array_merge([
            'subtotal' => round($subtotal, 2),
            'diskon' => $discount,
            'total_harga' => round($subtotal - $discount, 2),
        ], $overrides);

        $order = Pesanan::factory()->create($attributes);

        foreach ($lines as $line) {
            $lineSubtotal = round((float) $line['harga'] * (float) $line['jumlah'], 2);

            DetailPesanan::factory()->create([
                'id_pesanan' => $order->id_pesanan,
                'harga_satuan' => $line['harga'],
                'jumlah' => $line['jumlah'],
                'satuan' => $line['satuan'] ?? 'kg',
                'subtotal' => $lineSubtotal,
                'alokasi_diskon' => 0,
                'netto' => $lineSubtotal,
            ]);
        }

        return $order;
    }

    protected function successfulPayment(
        Pesanan $order,
        float $applied,
        MetodePembayaran $method,
        ?float $received = null,
    ): Pembayaran {
        $received ??= $applied;
        $change = $method->kode === 'tunai' ? round($received - $applied, 2) : 0.0;

        return Pembayaran::factory()->create([
            'id_pesanan' => $order->id_pesanan,
            'id_metode_pembayaran' => $method->id_metode_pembayaran,
            'kode_metode' => $method->kode,
            'jumlah_bayar' => $received,
            'status_pembayaran' => 'berhasil',
            'amount_received' => $received,
            'amount_applied' => $applied,
            'change_amount' => $change,
            'tanggal_pembayaran' => now(),
        ]);
    }

    protected function validExpense(float $jumlah, ?string $tanggal = null): Pengeluaran
    {
        return Pengeluaran::factory()->create([
            'jumlah' => $jumlah,
            'tanggal' => $tanggal ?? now()->toDateString(),
            'status_pengeluaran' => 'berlaku',
            'biaya_benar_dikeluarkan' => true,
        ]);
    }
}