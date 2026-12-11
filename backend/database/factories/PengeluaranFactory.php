<?php

namespace Database\Factories;

use App\Models\Pengeluaran;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pengeluaran>
 */
class PengeluaranFactory extends Factory
{
    protected $model = Pengeluaran::class;

    public function definition(): array
    {
        return [
            'kode_pengeluaran' => 'EXP-'.Str::upper(Str::random(10)),
            'kategori' => 'Operasional',
            'deskripsi' => fake()->sentence(),
            'jumlah' => fake()->randomFloat(2, 5000, 500000),
            'tanggal' => now()->toDateString(),
            'id_user' => null,
            'is_automatic' => false,
            'status_pengeluaran' => 'berlaku',
            'biaya_benar_dikeluarkan' => true,
            'tidak_dapat_dikembalikan' => false,
        ];
    }

    public function cancelledSourceCost(): static
    {
        return $this->state(fn () => [
            'source_type' => 'antar_jemput',
            'source_id' => fake()->numberBetween(1, 100000),
            'source_component' => 'biaya_aktual',
            'is_automatic' => true,
            'tidak_dapat_dikembalikan' => true,
            'duplicate_key' => 'antar_jemput:'.fake()->unique()->numberBetween(1, 100000).':biaya_aktual',
        ]);
    }
}
