<?php

namespace Database\Seeders;

use App\Models\Layanan;
use App\Models\WaktuLayanan;
use Illuminate\Database\Seeder;
// use Illuminate\Support\Facades\DB;

/**
 * Katalog layanan default.
 *
 * Aturan penting (kontrak/business, bukan sekadar penambahan baris):
 * - Identitas layanan = (nama_layanan, id_waktu_layanan, jenis_layanan).
 * - Hanya baris identitas yang belum ada yang dibuat.
 * - harga, deskripsi, dan is_active yang sudah disesuaikan pengguna
 *   TIDAK ditimpa. Seeder tidak pernah mengembalikan harga ke default.
 * - Express 4 Jam hanya berlaku untuk layanan kiloan.
 * - Harga default "Cuci Setrika + Express 4 Jam" untuk kiloan tetap Rp15.000/kg
 *   sesuai ketentuan bisnis.
 *
 * Karena id_waktu_layanan boleh NULL (Cuci Basah / Kering Saja), kombinasi
 * identitas menggunakan string konsisten agar tidak menghasilkan duplikat.
 */
class LayananSeeder extends Seeder
{
    /**
     * @var array<string, array{nama_layanan: string, waktu: string|null, jenis_layanan: string, jenis_finishing: string, harga: int, deskripsi: string}>
     */
    private const DEFAULTS = [
        // KILOAN
        'Cuci Setrika|Reguler|kiloan' => [
            'nama_layanan' => 'Cuci Setrika',
            'waktu' => 'Reguler',
            'jenis_layanan' => 'kiloan',
            'jenis_finishing' => 'setrika',
            'harga' => 7000,
            'deskripsi' => 'Cuci, keringkan, dan setrika. Estimasi 2–3 hari.',
        ],
        'Cuci Setrika|Express 1 Hari|kiloan' => [
            'nama_layanan' => 'Cuci Setrika',
            'waktu' => 'Express 1 Hari',
            'jenis_layanan' => 'kiloan',
            'jenis_finishing' => 'setrika',
            'harga' => 9000,
            'deskripsi' => 'Cuci, keringkan, dan setrika. Estimasi 1 hari.',
        ],
        'Cuci Setrika|Express 4 Jam|kiloan' => [
            'nama_layanan' => 'Cuci Setrika',
            'waktu' => 'Express 4 Jam',
            'jenis_layanan' => 'kiloan',
            'jenis_finishing' => 'setrika',
            'harga' => 15000,
            'deskripsi' => 'Cuci, keringkan, dan setrika. Estimasi 4 jam.',
        ],
        'Cuci Kering|Reguler|kiloan' => [
            'nama_layanan' => 'Cuci Kering',
            'waktu' => 'Reguler',
            'jenis_layanan' => 'kiloan',
            'jenis_finishing' => 'lipat',
            'harga' => 5000,
            'deskripsi' => 'Cuci, keringkan, kemudian dilipat tanpa disetrika.',
        ],
        'Cuci Kering|Express 1 Hari|kiloan' => [
            'nama_layanan' => 'Cuci Kering',
            'waktu' => 'Express 1 Hari',
            'jenis_layanan' => 'kiloan',
            'jenis_finishing' => 'lipat',
            'harga' => 7000,
            'deskripsi' => 'Cuci, keringkan, kemudian dilipat tanpa disetrika. Estimasi 1 hari.',
        ],
        'Cuci Basah|null|kiloan' => [
            'nama_layanan' => 'Cuci Basah',
            'waktu' => null,
            'jenis_layanan' => 'kiloan',
            'jenis_finishing' => 'lipat',
            'harga' => 2000,
            'deskripsi' => 'Cuci kemudian langsung masuk finishing lipat. Minimal 5 kg.',
        ],
        'Setrika|Reguler|kiloan' => [
            'nama_layanan' => 'Setrika',
            'waktu' => 'Reguler',
            'jenis_layanan' => 'kiloan',
            'jenis_finishing' => 'setrika',
            'harga' => 6000,
            'deskripsi' => 'Layanan setrika reguler. Estimasi 2–3 hari.',
        ],
        'Setrika|Express 1 Hari|kiloan' => [
            'nama_layanan' => 'Setrika',
            'waktu' => 'Express 1 Hari',
            'jenis_layanan' => 'kiloan',
            'jenis_finishing' => 'setrika',
            'harga' => 8000,
            'deskripsi' => 'Layanan setrika express. Estimasi 1 hari.',
        ],
        'Kering Saja|null|kiloan' => [
            'nama_layanan' => 'Kering Saja',
            'waktu' => null,
            'jenis_layanan' => 'kiloan',
            'jenis_finishing' => 'lipat',
            'harga' => 3000,
            'deskripsi' => 'Pengeringan kemudian dilipat tanpa disetrika. Minimal 5 kg.',
        ],

        // SATUAN
        'Bedcover Tebal|null|satuan' => [
            'nama_layanan' => 'Bedcover Tebal',
            'waktu' => null,
            'jenis_layanan' => 'satuan',
            'jenis_finishing' => 'lipat',
            'harga' => 25000,
            'deskripsi' => 'Layanan bedcover ukuran tebal.',
        ],
        'Bedcover Tipis 1|null|satuan' => [
            'nama_layanan' => 'Bedcover Tipis 1',
            'waktu' => null,
            'jenis_layanan' => 'satuan',
            'jenis_finishing' => 'lipat',
            'harga' => 20000,
            'deskripsi' => 'Layanan bedcover tipis kategori 1.',
        ],
        'Bedcover Tipis 2|null|satuan' => [
            'nama_layanan' => 'Bedcover Tipis 2',
            'waktu' => null,
            'jenis_layanan' => 'satuan',
            'jenis_finishing' => 'lipat',
            'harga' => 15000,
            'deskripsi' => 'Layanan bedcover tipis kategori 2.',
        ],
        'Boneka Besar|null|satuan' => [
            'nama_layanan' => 'Boneka Besar',
            'waktu' => null,
            'jenis_layanan' => 'satuan',
            'jenis_finishing' => 'lipat',
            'harga' => 25000,
            'deskripsi' => 'Layanan pencucian boneka ukuran besar.',
        ],
        'Boneka Sedang|null|satuan' => [
            'nama_layanan' => 'Boneka Sedang',
            'waktu' => null,
            'jenis_layanan' => 'satuan',
            'jenis_finishing' => 'lipat',
            'harga' => 20000,
            'deskripsi' => 'Layanan pencucian boneka ukuran sedang.',
        ],
        'Boneka Kecil|null|satuan' => [
            'nama_layanan' => 'Boneka Kecil',
            'waktu' => null,
            'jenis_layanan' => 'satuan',
            'jenis_finishing' => 'lipat',
            'harga' => 10000,
            'deskripsi' => 'Layanan pencucian boneka ukuran kecil.',
        ],
        'Jaket Tebal|null|satuan' => [
            'nama_layanan' => 'Jaket Tebal',
            'waktu' => null,
            'jenis_layanan' => 'satuan',
            'jenis_finishing' => 'lipat',
            'harga' => 20000,
            'deskripsi' => 'Layanan pencucian jaket tebal.',
        ],
        'Jaket Tipis|null|satuan' => [
            'nama_layanan' => 'Jaket Tipis',
            'waktu' => null,
            'jenis_layanan' => 'satuan',
            'jenis_finishing' => 'lipat',
            'harga' => 10000,
            'deskripsi' => 'Layanan pencucian jaket tipis.',
        ],
    ];

    public function run(): void
    {
        foreach (self::DEFAULTS as $key => $item) {
            $this->ensureService($key, $item);
        }
    }

    /**
     * Membuat layanan hanya bila identitas belum ada. Tidak pernah mengubah
     * harga/deskripsi/status baris yang sudah ada.
     *
     * @param  array{nama_layanan: string, waktu: string|null, jenis_layanan: string, jenis_finishing: string, harga: int, deskripsi: string}  $item
     */
    private function ensureService(string $identityKey, array $item): void
    {
        $waktuId = $this->resolveTime($item['waktu']);

        if ($waktuId === 'invalid') {
            \Illuminate\Support\Facades\Log::warning("Waktu layanan \"{$item['waktu']}\" tidak tersedia. Layanan \"{$item['nama_layanan']}\" dilewati.");

            return;
        }

        $existing = Layanan::query()
            ->where('nama_layanan', $item['nama_layanan'])
            ->where('jenis_layanan', $item['jenis_layanan'])
            ->where(function ($query) use ($waktuId) {
                if ($waktuId === null) {
                    $query->whereNull('id_waktu_layanan');
                } else {
                    $query->where('id_waktu_layanan', $waktuId);
                }
            })
            ->first();

        if ($existing !== null) {
            return;
        }

        // Identitas selalu unik di level baris; cek yang ini cukup.

        $attributes = [
            'nama_layanan' => $item['nama_layanan'],
            'id_waktu_layanan' => $waktuId,
            'jenis_layanan' => $item['jenis_layanan'],
            'jenis_finishing' => $item['jenis_finishing'],
            'harga' => $item['harga'],
            'deskripsi' => $item['deskripsi'],
            'is_active' => true,
        ];

        $fillable = array_values(array_intersect(array_keys($attributes), (new Layanan())->getFillable()));

        Layanan::create(array_intersect_key($attributes, array_flip($fillable)));
    }

    /**
     * @return int|null|string
     */
    private function resolveTime(?string $nama): int|null|string
    {
        if ($nama === null) {
            return null;
        }

        $id = WaktuLayanan::where('nama_waktu', $nama)->value('id_waktu_layanan');

        if ($id === null) {
            return 'invalid';
        }

        return (int) $id;
    }
}
