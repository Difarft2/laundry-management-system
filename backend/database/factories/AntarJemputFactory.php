<?php

namespace Database\Factories;

use App\Models\AntarJemput;
use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AntarJemput>
 */
class AntarJemputFactory extends Factory
{
    protected $model = AntarJemput::class;

    public function definition(): array
    {
        return [
            'id_pesanan' => Pesanan::factory(),
            'id_kurir' => null,
            'sumber' => 'internal',
            'jenis_antar_jemput' => 'penjemputan',
            'status_antar_jemput' => 'menunggu',
            'alamat_tujuan' => fake()->address(),
            'nama_penerima' => fake()->name(),
            'no_hp_penerima' => fake()->numerify('08##########'),
            'jadwal' => now()->addDay(),
            'tanggal_selesai' => null,
            'catatan' => null,
            'biaya_aktual' => null,
        ];
    }

    public function landing(): static
    {
        return $this->state(fn () => [
            'id_pesanan' => null,
            'sumber' => 'landing',
            'status_antar_jemput' => 'menunggu_verifikasi',
            'landing_reference' => 'LR-'.fake()->unique()->numerify('########'),
        ]);
    }
}
