<?php

namespace Database\Seeders;

use App\Models\WaktuLayanan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Kategori waktu layanan default.
 *
 * Idempoten dan non-destructive:
 * - Hanya menambah kategori dengan nama yang belum ada.
 * - Estimasi, deskripsi, dan status aktif yang sudah diubah pengguna
 *   TIDAK ditimpa.
 *
 * Kompatibilitas V1/V2: kolom jam (estimasi_min_jam/estimasi_max_jam) adalah
 * sumber utama; estimasi_hari (wajib NOT NULL pada V1 lama) diisi turunan dari
 * batas jam, kecuali pengguna sudah menetapkan nilainya.
 */
class WaktuLayananSeeder extends Seeder
{
    /**
     * @return list<array{
     *   nama_waktu: string,
     *   estimasi_min_jam: int,
     *   estimasi_max_jam: int,
     *   deskripsi: string
     * }>
     */
    private const DEFAULTS = [
        [
            'nama_waktu' => 'Reguler',
            'estimasi_min_jam' => 48,
            'estimasi_max_jam' => 72,
            'deskripsi' => 'Estimasi pengerjaan 2 sampai 3 hari.',
        ],
        [
            'nama_waktu' => 'Express 1 Hari',
            'estimasi_min_jam' => 24,
            'estimasi_max_jam' => 24,
            'deskripsi' => 'Estimasi pengerjaan 1 hari.',
        ],
        [
            'nama_waktu' => 'Express 4 Jam',
            'estimasi_min_jam' => 4,
            'estimasi_max_jam' => 4,
            'deskripsi' => 'Estimasi pengerjaan 4 jam.',
        ],
    ];

    public function run(): void
    {
        foreach (self::DEFAULTS as $item) {
            $this->insertIfMissing($item);
        }
    }

    /**
     * @param  array{nama_waktu: string, estimasi_min_jam: int, estimasi_max_jam: int, deskripsi: string}  $item
     */
    private function insertIfMissing(array $item): void
    {
        $existing = WaktuLayanan::where('nama_waktu', $item['nama_waktu'])->first();

        if ($existing !== null) {
            return;
        }

        $attributes = [
            'nama_waktu' => $item['nama_waktu'],
            'estimasi_min_jam' => $item['estimasi_min_jam'],
            'estimasi_max_jam' => $item['estimasi_max_jam'],
            'deskripsi' => $item['deskripsi'],
            'estimasi_hari' => max(1, (int) ceil($item['estimasi_max_jam'] / 24)),
            'is_active' => true,
        ];

        $fillable = array_values(array_intersect(
            array_keys($attributes),
            (new WaktuLayanan())->getFillable(),
        ));

        if ($fillable === []) {
            // Fallback bila model tidak mengenal fillable: pakai query builder.
            DB::table('waktu_layanan')->insert($attributes + [
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return;
        }

        WaktuLayanan::create(array_intersect_key($attributes, array_flip($fillable)));
    }
}