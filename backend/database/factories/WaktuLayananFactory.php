<?php

namespace Database\Factories;

use App\Models\WaktuLayanan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends Factory<WaktuLayanan>
 */
class WaktuLayananFactory extends Factory
{
    protected $model = WaktuLayanan::class;

    public function definition(): array
    {
        $minJam = fake()->numberBetween(1, 48);
        $maxJam = $minJam + fake()->numberBetween(0, 24);

        return [
            'nama_waktu' => 'Reguler '.fake()->unique()->numberBetween(1, 99999),
            // Kept for V1 rows: the column is NOT NULL in the V1 schema, but
            // the model does not mark it fillable (see newModel() below).
            'estimasi_hari' => max(1, (int) ceil($maxJam / 24)),
            'estimasi_min_jam' => $minJam,
            'estimasi_max_jam' => $maxJam,
            'deskripsi' => fake()->sentence(),
            'is_active' => true,
        ];
    }

    /**
     * `estimasi_hari` is required by the V1 `waktu_layanan` table but is not
     * in WaktuLayanan::$fillable. forceFill() keeps factory-created rows valid
     * without modifying the application model.
     */
    public function newModel(array $attributes = []): Model
    {
        $model = parent::newModel($attributes);

        $hari = $attributes['estimasi_hari'] ?? null;

        if ($hari === null) {
            $maxHours = (int) ($attributes['estimasi_max_jam'] ?? $model->estimasi_max_jam ?? 0);
            $hari = max(1, (int) ceil($maxHours / 24));
        }

        $model->forceFill(['estimasi_hari' => $hari]);

        return $model;
    }
}
