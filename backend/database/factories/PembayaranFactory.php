<?php

namespace Database\Factories;

use App\Models\MetodePembayaran;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pembayaran>
 */
class PembayaranFactory extends Factory
{
    protected $model = Pembayaran::class;

    public function definition(): array
    {
        $amount = fake()->randomFloat(2, 10000, 100000);

        return [
            'id_pesanan' => Pesanan::factory(),
            'id_metode_pembayaran' => MetodePembayaran::factory()->cash(),
            'kode_metode' => 'tunai',
            'id_user' => null,
            'kode_pembayaran' => 'PAY-'.Str::upper(Str::random(10)),
            'jumlah_bayar' => $amount,
            'idempotency_key' => (string) Str::uuid(),
            'payload_hash' => hash('sha256', (string) Str::uuid()),
            'id_percobaan' => (string) Str::uuid(),
            'attempt_no' => 1,
            'is_latest_attempt' => true,
            'sumber' => 'v2',
            'jenis_pembayaran' => 'pelunasan',
            'status_pembayaran' => 'berhasil',
            'tanggal_pembayaran' => now(),
            'amount_received' => $amount,
            'amount_applied' => $amount,
            'change_amount' => 0,
            'catatan' => null,
        ];
    }

    public function pendingTransfer(): static
    {
        return $this->state(fn () => [
            'id_metode_pembayaran' => MetodePembayaran::factory()->transfer(),
            'kode_metode' => 'transfer_bank',
            'status_pembayaran' => 'menunggu',
            'amount_applied' => 0,
            'expires_at' => now()->addHour(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'status_pembayaran' => 'kedaluwarsa',
            'amount_applied' => 0,
            'expires_at' => now()->subMinute(),
            'expired_at' => now(),
        ]);
    }
}
