<?php

namespace Database\Factories;

use App\Models\DetailPesanan;
use App\Models\Layanan;
use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetailPesanan>
 */
class DetailPesananFactory extends Factory
{
    protected $model = DetailPesanan::class;

    public function definition(): array
    {
        $harga = fake()->randomFloat(2, 5000, 50000);
        $jumlah = fake()->randomFloat(2, 1, 5);
        $subtotal = round($harga * $jumlah, 2);

        return [
            'id_pesanan' => Pesanan::factory(),
            'id_layanan' => Layanan::factory(),
            'nama_layanan' => fake()->words(2, true),
            'harga_satuan' => $harga,
            'jumlah' => $jumlah,
            'satuan' => 'kg',
            'subtotal' => $subtotal,
            'catatan' => null,
            'alokasi_diskon' => 0,
            'netto' => $subtotal,
        ];
    }
}
