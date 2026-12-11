<?php

namespace Database\Factories;

use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pesanan>
 */
class PesananFactory extends Factory
{
    protected $model = Pesanan::class;

    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 20000, 200000);

        return [
            'id_user' => null,
            'kode_pesanan' => 'PO-'.fake()->unique()->numerify('########'),
            'nama_pelanggan' => fake()->name(),
            'no_hp' => fake()->numerify('08##########'),
            'alamat' => fake()->address(),
            'tanggal_masuk' => now(),
            'estimasi_selesai' => now()->addDays(3),
            'status_pesanan' => 'menunggu',
            'subtotal' => $subtotal,
            'diskon' => 0,
            'total_harga' => $subtotal,
            'catatan' => null,
        ];
    }

    public function withCustomer(int $customerId): static
    {
        return $this->state(fn () => ['customer_id' => $customerId]);
    }
}
