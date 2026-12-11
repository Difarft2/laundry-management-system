<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Metode pembayaran default.
 *
 * Idempoten dan non-destructive:
 * - Hanya MENAMBAHKAN baris dengan kode yang belum ada.
 * - Status aktif, nama, dan deskripsi yang sudah disesuaikan pengguna
 *   TIDAK ditimpa. Karena itu metode yang sengaja dinonaktifkan tidak
 *   akan diaktifkan kembali oleh seeder.
 */
class MetodePembayaranSeeder extends Seeder
{
    /** @var array<string, array{nama_metode: string, deskripsi: string}> */
    private const METHODS = [
        'tunai' => [
            'nama_metode' => 'Tunai',
            'deskripsi' => 'Pembayaran secara langsung menggunakan uang tunai.',
        ],
        'transfer_bank' => [
            'nama_metode' => 'Transfer Bank',
            'deskripsi' => 'Pembayaran melalui transfer rekening bank.',
        ],
        'qris' => [
            'nama_metode' => 'QRIS',
            'deskripsi' => 'Pembayaran menggunakan kode QRIS.',
        ],
    ];

    public function run(): void
    {
        if (! DB::table('metode_pembayaran')->where('kode', 'tunai')->exists()
            && ! DB::table('metode_pembayaran')->where('kode', 'transfer_bank')->exists()
            && ! DB::table('metode_pembayaran')->where('kode', 'qris')->exists()) {
            // Tabel sama sekali belum diisi: isi seluruh default.
            foreach (self::METHODS as $code => $method) {
                $this->insertIfMissing($code, $method);
            }

            return;
        }

        foreach (self::METHODS as $code => $method) {
            $this->insertIfMissing($code, $method);
        }
    }

    /**
     * @param  array{nama_metode: string, deskripsi: string}  $method
     */
    private function insertIfMissing(string $code, array $method): void
    {
        $exists = DB::table('metode_pembayaran')->where('kode', $code)->exists();

        if ($exists) {
            return;
        }

        DB::table('metode_pembayaran')->insert([
            'nama_metode' => $method['nama_metode'],
            'kode' => $code,
            'deskripsi' => $method['deskripsi'],
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}