<?php

namespace Database\Factories;

use App\Models\MetodePembayaran;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MetodePembayaran>
 */
class MetodePembayaranFactory extends Factory
{
    protected $model = MetodePembayaran::class;

    public function definition(): array
    {
        return [
            'nama_metode' => 'Metode '.fake()->unique()->word(),
            'kode' => fake()->unique()->slug(2),
            'deskripsi' => fake()->sentence(),
            'is_active' => true,
        ];
    }

    public function cash(): static
    {
        return $this->state(fn () => ['nama_metode' => 'Tunai', 'kode' => 'tunai']);
    }

    public function transfer(): static
    {
        return $this->state(fn () => ['nama_metode' => 'Transfer Bank', 'kode' => 'transfer_bank']);
    }

    public function qris(): static
    {
        return $this->state(fn () => ['nama_metode' => 'QRIS', 'kode' => 'qris']);
    }
}
