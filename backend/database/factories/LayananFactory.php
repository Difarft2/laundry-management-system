<?php

namespace Database\Factories;

use App\Models\Layanan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Layanan>
 */
class LayananFactory extends Factory
{
    protected $model = Layanan::class;

    public function definition(): array
    {
        return [
            'id_waktu_layanan' => WaktuLayananFactory::new(),
            'nama_layanan' => 'Layanan '.fake()->unique()->word(),
            'jenis_layanan' => 'kiloan',
            'jenis_finishing' => 'lipat',
            'harga' => fake()->randomFloat(2, 5000, 50000),
            'deskripsi' => fake()->sentence(),
            'is_active' => true,
        ];
    }

    public function satuan(): static
    {
        return $this->state(fn () => ['jenis_layanan' => 'satuan']);
    }
}
