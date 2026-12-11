<?php

namespace App\Services\Demo;

use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\LayananSeeder;
use Database\Seeders\MetodePembayaranSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WaktuLayananSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

/**
 * Builds the interconnected Development demo dataset for manual Core/BI V2
 * testing. Every business row written by this class carries the
 * `pemuda-laundry-demo-v1` identity in a deterministic DEMO-* natural key.
 *
 * The seeder is deliberately a one-shot, transaction-guarded operation: a
 * second invocation detects the existing dataset and performs no writes.
 */
final class DemoDatasetSeeder
{
    public const IDENTITY = 'pemuda-laundry-demo-v1';

    private const REQUIRED_TABLES = [
        'users', 'roles', 'permissions', 'model_has_roles',
        'metode_pembayaran', 'waktu_layanan', 'layanan',
        'customers', 'regions', 'region_imports', 'expense_categories',
        'pesanan', 'detail_pesanan', 'discount_allocations', 'riwayat_status_pesanan',
        'proses_laundry', 'riwayat_proses_laundry',
        'pembayaran', 'payment_attempt_events', 'payment_reconciliations',
        'antar_jemput', 'riwayat_antar_jemput',
        'pengeluaran', 'expense_status_histories',
        'refunds', 'refund_events', 'bi_audit_trails', 'customer_mapping_reviews',
    ];

    /** @var array<string, int> */
    private array $created = [];

    /** @var array<string, int> */
    private array $existing = [];

    /** @var array<int, int> */
    private array $userIds = [];

    /** @var array<int, int> */
    private array $layananIds = [];

    /** @var array<string, int> */
    private array $layananByCode = [];

    /** @var array<int, int> */
    private array $customerIds = [];

    /** @var array<int, int> */
    private array $orderIds = [];

    /** @var array<string, int> */
    private array $paymentIds = [];

    /** @var array<int, int> */
    private array $categoryIds = [];

    /** @var array<int, string> */
    private array $methodCodes = [];

    /** @var array<string, int> */
    private array $regionIds = [];

    public function guardError(): ?string
    {
        if (! app()->environment('local')) {
            return 'demo:seed hanya boleh dijalankan pada lingkungan Development/local. Environment aktif: '.app()->environment().'.';
        }

        if (config('database.default') !== 'mysql') {
            return 'demo:seed memerlukan koneksi database mysql. Koneksi aktif: '.config('database.default').'.';
        }

        $connection = config('database.connections.mysql');
        $database = (string) ($connection['database'] ?? '');
        $host = (string) ($connection['host'] ?? '');
        $port = (string) ($connection['port'] ?? '');

        if ($database !== 'laundry') {
            return "demo:seed hanya boleh menyasar database 'laundry'. Database aktif: '{$database}'.";
        }

        if (! in_array($host, ['127.0.0.1', 'localhost', '::1'], true) || $port !== '3306') {
            return "demo:seed hanya boleh menyasar MySQL lokal 127.0.0.1:3306. Aktif: {$host}:{$port}.";
        }

        $forcedTarget = env('BI_DB_MIGRATION_TARGET');
        if ($forcedTarget !== null && $forcedTarget !== '' && $forcedTarget !== 'laundry') {
            return "BI_DB_MIGRATION_TARGET='{$forcedTarget}' tidak boleh dipakai oleh demo:seed.";
        }

        foreach (self::REQUIRED_TABLES as $table) {
            if (! Schema::hasTable($table)) {
                return "Tabel '{$table}' belum ada. Jalankan migrasi pada database 'laundry' terlebih dahulu.";
            }
        }

        return null;
    }

    /**
     * @return array{skipped: bool, created: array<string, int>, existing: array<string, int>, totals: array<string, int>}
     */
    public function run(): array
    {
        if ($this->detectDataset()) {
            return [
                'skipped' => true,
                'created' => [],
                'existing' => $this->existingCounts(),
                'totals' => $this->existingCounts(),
            ];
        }

        DB::transaction(function (): void {
            $this->ensureMasterData();
            $this->createRegions();
            $this->createExpenseCategories();
            $this->createCustomers();
            $this->createOrders();
            $this->createTasks();
            $this->createManualExpenses();
            $this->createRefunds();
            $this->createMappingReviews();
            $this->createFinalAuditTrail();
        });

        $totals = $this->existingCounts();

        return [
            'skipped' => false,
            'created' => $this->created,
            'existing' => $totals,
            'totals' => $totals,
        ];
    }

    private function detectDataset(): bool
    {
        $customers = (int) DB::table('customers')->where('kode_customer', 'like', 'DEMO-CUST-%')->count();
        $orders = (int) DB::table('pesanan')->where('kode_pesanan', 'like', 'DEMO-ORD-%')->count();

        return $customers > 0 || $orders > 0;
    }

    /**
     * @return array<string, int>
     */
    private function existingCounts(): array
    {
        $result = [];
        foreach (self::REQUIRED_TABLES as $table) {
            $result[$table] = (int) DB::table($table)->count();
        }

        return $result;
    }

    private function ensureMasterData(): void
    {
        // Additive only; the migration-managed bi.* grants are never revoked.
        $beforePermissions = (int) DB::table('permissions')->count();
        $beforeGrants = (int) DB::table('role_has_permissions')->count();
        (new RolePermissionSeeder())->run();
        $this->created['permissions'] = max(0, (int) DB::table('permissions')->count() - $beforePermissions);
        $this->created['role_has_permissions'] = max(0, (int) DB::table('role_has_permissions')->count() - $beforeGrants);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $before = [];
        foreach (['metode_pembayaran', 'waktu_layanan', 'layanan'] as $table) {
            $before[$table] = (int) DB::table($table)->count();
        }

        if ((int) DB::table('metode_pembayaran')->count() === 0) {
            (new MetodePembayaranSeeder())->run();
        }
        if ((int) DB::table('waktu_layanan')->count() === 0) {
            (new WaktuLayananSeeder())->run();
        }
        if ((int) DB::table('layanan')->count() === 0) {
            (new LayananSeeder())->run();
        }

        foreach (['metode_pembayaran', 'waktu_layanan', 'layanan'] as $table) {
            $after = (int) DB::table($table)->count();
            $this->created[$table] = max(0, $after - ($before[$table] ?? $after));
        }

        foreach (DB::table('layanan')->orderBy('id_layanan')->get() as $service) {
            $this->layananIds[] = (int) $service->id_layanan;
            $this->layananByCode[$service->nama_layanan.'|'.($service->id_waktu_layanan ?? '-')] = (int) $service->id_layanan;
        }

        foreach (DB::table('metode_pembayaran')->orderBy('id_metode_pembayaran')->get() as $method) {
            $this->methodCodes[(int) $method->id_metode_pembayaran] = (string) $method->kode;
        }

        $accounts = [
            'owner' => ['owner@owner.com', 'Owner Laundry', 'owner123', '081200000001'],
            'admin' => ['admin@admin.com', 'Administrator', 'admin123', '081200000002'],
            'karyawan' => ['karyawan@karyawan.com', 'Karyawan Laundry', 'karyawan123', '081200000003'],
            'kurir' => ['kurir@kurir.com', 'Kurir Laundry', 'kurir123', '081200000004'],
            'kurir_2' => ['kurir2@kurir.com', 'Kurir Cadangan Demo', 'kurir123', '081200000005'],
        ];

        foreach ($accounts as $key => [$email, $name, $password, $phone]) {
            $existing = DB::table('users')->where('email', $email)->first();

            if ($existing === null) {
                $id = DB::table('users')->insertGetId([
                    'name' => $name,
                    'email' => $email,
                    'no_hp' => $phone,
                    'password' => Hash::make($password),
                    'status' => 'active',
                    'created_at' => $this->dbTime('2026-06-01 07:00:00'),
                    'updated_at' => $this->dbTime('2026-06-01 07:00:00'),
                ], 'id');
                $this->created['users'] = ($this->created['users'] ?? 0) + 1;
            } else {
                $id = (int) $existing->id;
            }

            $this->userIds[$key] = $id;
            $roleName = $key === 'kurir_2' ? 'kurir' : $key;
            $role = Role::findByName($roleName, 'web');
            $user = User::findOrFail($id);
            if (! $user->hasRole($roleName)) {
                $user->assignRole($role);
                $this->created['model_has_roles'] = ($this->created['model_has_roles'] ?? 0) + 1;
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function createRegions(): void
    {
        $regions = [
            ['code' => 'DEMO-REG-PV-01', 'nama' => 'Jawa Barat', 'level' => 'provinsi', 'parent' => null],
            ['code' => 'DEMO-REG-KK-01', 'nama' => 'Kota Bandung', 'level' => 'kota_kabupaten', 'parent' => 'DEMO-REG-PV-01'],
            ['code' => 'DEMO-REG-KK-02', 'nama' => 'Kabupaten Bandung', 'level' => 'kota_kabupaten', 'parent' => 'DEMO-REG-PV-01'],
            ['code' => 'DEMO-REG-KC-01', 'nama' => 'Coblong', 'level' => 'kecamatan', 'parent' => 'DEMO-REG-KK-01'],
            ['code' => 'DEMO-REG-KC-02', 'nama' => 'Bandung Wetan', 'level' => 'kecamatan', 'parent' => 'DEMO-REG-KK-01'],
            ['code' => 'DEMO-REG-KC-03', 'nama' => 'Soreang', 'level' => 'kecamatan', 'parent' => 'DEMO-REG-KK-02'],
            ['code' => 'DEMO-REG-KC-04', 'nama' => 'Baleendah', 'level' => 'kecamatan', 'parent' => 'DEMO-REG-KK-02'],
        ];

        $now = $this->dbTime('2026-06-01 07:10:00');
        foreach ($regions as $region) {
            $id = DB::table('regions')->insertGetId([
                'code' => $region['code'],
                'nama' => $region['nama'],
                'level' => $region['level'],
                'parent_id' => $region['parent'] === null ? null : $this->regionIds[$region['parent']],
                'source' => self::IDENTITY,
                'version' => 'demo-1',
                'aktif' => 1,
                'imported_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ], 'id_region');
            $this->regionIds[$region['code']] = $id;
            $this->created['regions'] = ($this->created['regions'] ?? 0) + 1;
        }

        DB::table('region_imports')->insertGetId([
            'source' => self::IDENTITY,
            'version' => 'demo-1',
            'imported_by' => $this->userIds['admin'],
            'row_count' => count($regions),
            'metadata' => json_encode(['marker' => 'DEMO-DATA', 'scope' => 'regional demo master']),
            'created_at' => $now,
            'updated_at' => $now,
        ], 'id_region_import');
        $this->created['region_imports'] = 1;
    }

    private function createExpenseCategories(): void
    {
        $categories = [
            ['DEMO-CAT-BBM', 'BBM Kurir'],
            ['DEMO-CAT-PARKIR', 'Parkir Kurir'],
            ['DEMO-CAT-DETERGEN', 'Deterjen & Bahan Cuci'],
            ['DEMO-CAT-PLASTIK', 'Plastik & Kemasan'],
            ['DEMO-CAT-LISTRIK', 'Listrik & Air'],
            ['DEMO-CAT-LAIN', 'Biaya Operasional Lain'],
        ];

        $now = $this->dbTime('2026-06-01 07:15:00');
        foreach ($categories as [$code, $name]) {
            $this->categoryIds[$code] = DB::table('expense_categories')->insertGetId([
                'kode_kategori' => $code,
                'nama_kategori' => $name,
                'aktif' => 1,
                'created_by' => $this->userIds['owner'],
                'created_at' => $now,
                'updated_at' => $now,
            ], 'id_kategori');
            $this->created['expense_categories'] = ($this->created['expense_categories'] ?? 0) + 1;
        }
    }

    private function createCustomers(): void
    {
        $names = [
            'Sinta Maharani', 'Rangga Prasetyo', 'Alya Ramadhani', 'Bima Wicaksono',
            'Nadia Kusuma', 'Fajar Nugroho', 'Citra Anggraini', 'Dimas Setiawan',
            'Maya Kartika', 'Ilham Maulana', 'Putri Wulandari', 'Rizky Ananda',
            'Dewi Lestari', 'Aditya Firmansyah', 'Sarah Aulia', 'Reza Mahendra',
            'Intan Permata', 'Yusuf Hidayat', 'Gita Salsabila', 'Arif Budiman',
            'Laras Sekar', 'Bagas Prakoso', 'Tania Rahmawati', 'Ferdian Ramdani',
        ];
        $streets = [
            'Jl. Angin Ribut', 'Jl. Mawar Indah', 'Jl. Pinus Raya', 'Jl. Melati Putih',
            'Jl. Cempaka Wangi', 'Jl. Kerti Sari', 'Jl. Beringin Jaya', 'Jl. Dahlia Emas',
        ];
        $kecamatan = ['DEMO-REG-KC-01', 'DEMO-REG-KC-02', 'DEMO-REG-KC-03', 'DEMO-REG-KC-04'];

        foreach ($names as $index => $name) {
            $number = $index + 1;
            $phone = $index === 22 || $index === 23
                ? '081377700077' // deliberately ambiguous pair for mapping review
                : sprintf('0813%08d', 60000000 + $number);
            $district = $kecamatan[$index % 4];
            $city = in_array($district, ['DEMO-REG-KC-01', 'DEMO-REG-KC-02'], true)
                ? 'DEMO-REG-KK-01' : 'DEMO-REG-KK-02';
            $createdAt = $this->dbTime(sprintf('2026-%02d-%02d 08:30:00', 5 + ($index % 6), 2 + ($index % 20)));
            $status = in_array($index, [22, 23], true) ? 'perlu_ditinjau' : 'aktif';

            $this->customerIds[$index] = DB::table('customers')->insertGetId([
                'kode_customer' => sprintf('DEMO-CUST-%03d', $number),
                'nama_customer' => $name.' (Demo)',
                'no_hp' => $phone,
                'alamat' => sprintf('%s No. %d, DEMO-DATA', $streets[$index % 8], 10 + $index),
                'provinsi_code' => 'DEMO-REG-PV-01',
                'kota_kabupaten_code' => $city,
                'kecamatan_code' => $district,
                'status_validasi' => $status,
                'sumber' => 'v2',
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ], 'id_customer');
            $this->created['customers'] = ($this->created['customers'] ?? 0) + 1;
        }
    }

    private function createOrders(): void
    {
        $cancelled = [5, 17, 29, 41, 50];
        $currentStatuses = [
            'menunggu', 'diproses', 'finishing', 'finishing', 'selesai',
            'dibatalkan', 'menunggu', 'diproses', 'selesai',
        ];
        $days = [3, 6, 9, 12, 15, 18, 21, 24, 27];

        for ($i = 0; $i < 54; $i++) {
            $monthIndex = in_array($i, range(45, 53), true) ? 5 : intdiv($i, 9);
            $month = 6 + $monthIndex;
            $day = $days[$i % 9];
            $time = sprintf('%02d:%02d:00', 8 + ($i % 9), 5 + (($i % 4) * 7));
            $masuk = $this->dbTime(sprintf('2026-%02d-%02d %s', $month, $day, $time));

            $serviceId = $this->layananIds[($i * 5) % count($this->layananIds)];
            $service = DB::table('layanan')->where('id_layanan', $serviceId)->first();
            $isKiloan = $service->jenis_layanan === 'kiloan';
            $quantity = $isKiloan ? 5 + ($i % 8) : 1 + ($i % 3);
            $unit = $isKiloan ? 'kg' : 'pcs';
            $subtotal = $this->money((float) $service->harga * $quantity);

            $discountType = null;
            $discountValue = 0.0;
            if ($i % 7 === 0) {
                $discountType = 'persen';
                $discountValue = 10.0;
            } elseif ($i % 11 === 0) {
                $discountType = 'nominal';
                $discountValue = 5000.0;
            }
            $discount = $discountType === 'persen'
                ? $this->money($subtotal * $discountValue / 100)
                : $this->money($discountValue);
            $discount = min($discount, $subtotal);
            $total = $this->money($subtotal - $discount);

            $status = in_array($i, $cancelled, true)
                ? 'dibatalkan'
                : ($monthIndex === 5 ? $currentStatuses[$i % 9] : 'selesai');
            $subStatus = $i === 48 ? 'siap_diambil' : null;
            $fulfillment = ['dropoff', 'delivery', 'pickup_outlet'][$i % 3];

            $customerIndex = ($i * 7 + 3) % count($this->customerIds);
            $ambiguous = $i === 51;
            $customerId = $ambiguous ? null : $this->customerIds[$customerIndex];
            $customer = $ambiguous
                ? (object) [
                    'nama_customer' => 'Pelanggan Demo Belum Dipetakan',
                    'no_hp' => '081377700077',
                    'alamat' => 'Jl. Mawar Indah No. 99, DEMO-DATA',
                    'provinsi_code' => 'DEMO-REG-PV-01',
                    'kota_kabupaten_code' => 'DEMO-REG-KK-01',
                    'kecamatan_code' => 'DEMO-REG-KC-01',
                ]
                : DB::table('customers')->where('id_customer', $customerId)->first();

            $code = sprintf('DEMO-ORD-%s-%03d', $month === 6 ? '202606' : sprintf('2026%02d', $month), $i + 1);
            $completed = $status === 'selesai';
            $completedAt = $completed ? $this->dbTime(sprintf('2026-%02d-%02d %02d:%02d:00', $month, min($day + 2, 28), 15 + ($i % 3), 10 + ($i % 5) * 8)) : null;
            $completedBy = $completed
                ? ($fulfillment === 'delivery' ? $this->userIds['kurir'] : $this->userIds['karyawan'])
                : null;
            $voided = $i === 41;

            $orderId = DB::table('pesanan')->insertGetId([
                'id_user' => $this->userIds['karyawan'],
                'customer_id' => $customerId,
                'kode_pesanan' => $code,
                'nama_pelanggan' => $customer->nama_customer,
                'no_hp' => $customer->no_hp,
                'alamat' => $customer->alamat,
                'provinsi_code' => $customer->provinsi_code,
                'kota_kabupaten_code' => $customer->kota_kabupaten_code,
                'kecamatan_code' => $customer->kecamatan_code,
                'tanggal_masuk' => $masuk,
                'estimasi_selesai' => $this->dbTime(sprintf('2026-%02d-%02d %s', $month, min($day + 2, 28), $time)),
                'tanggal_selesai' => $completedAt,
                'status_pesanan' => $status,
                'sub_status' => $subStatus,
                'subtotal' => $subtotal,
                'diskon' => $discount,
                'tipe_diskon' => $discountType,
                'nilai_diskon' => $discountValue,
                'total_harga' => $total,
                'catatan' => 'DEMO-DATA pesanan dummy untuk manual testing.',
                'created_at' => $masuk,
                'updated_at' => $completedAt ?? $masuk,
                'fulfillment_type' => $fulfillment,
                'nama_penerima' => $completed ? $customer->nama_customer : null,
                'bukti_serah_terima' => $completed ? sprintf('DEMO-DATA/BUKTI-%03d', $i + 1) : null,
                'completed_at' => $completedAt,
                'completed_by' => $completedBy,
                'void_at' => $voided ? $this->dbTime(sprintf('2026-%02d-%02d 16:00:00', $month, min($day + 1, 28))) : null,
                'void_by' => $voided ? $this->userIds['owner'] : null,
                'void_reason' => $voided ? 'DEMO-DATA pesanan dibatalkan dan di-void untuk audit.' : null,
                'deleted_at' => $voided ? $this->dbTime(sprintf('2026-%02d-%02d 16:05:00', $month, min($day + 1, 28))) : null,
            ], 'id_pesanan');
            $this->orderIds[$i] = $orderId;
            $this->created['pesanan'] = ($this->created['pesanan'] ?? 0) + 1;

            $detailId = DB::table('detail_pesanan')->insertGetId([
                'id_pesanan' => $orderId,
                'id_layanan' => $serviceId,
                'nama_layanan' => $service->nama_layanan,
                'harga_satuan' => $service->harga,
                'jumlah' => $quantity,
                'satuan' => $unit,
                'subtotal' => $subtotal,
                'alokasi_diskon' => $discount,
                'netto' => $this->money($subtotal - $discount),
                'catatan' => 'DEMO-DATA satu layanan per nota sesuai keputusan Owner.',
                'created_at' => $masuk,
                'updated_at' => $masuk,
            ], 'id_detail_pesanan');
            $this->created['detail_pesanan'] = ($this->created['detail_pesanan'] ?? 0) + 1;

            DB::table('discount_allocations')->insertGetId([
                'id_pesanan' => $orderId,
                'id_detail_pesanan' => $detailId,
                'nominal' => $discount,
                'created_at' => $masuk,
                'updated_at' => $masuk,
            ], 'id_alokasi_diskon');
            $this->created['discount_allocations'] = ($this->created['discount_allocations'] ?? 0) + 1;

            $this->createOrderHistory($i, $orderId, $status, $subStatus, $masuk, $completedAt, $voided);
            $this->createProcess($i, $orderId, $detailId, $status, $masuk, $completedAt);
            $this->createPaymentsForOrder($i, $orderId, $total, $masuk, $month, $day);
            $this->createAudit('pesanan', $orderId, 'order_created', $this->userIds['karyawan'], $masuk, [
                'kode_pesanan' => $code,
                'total_harga' => $total,
                'marker' => self::IDENTITY,
            ]);
        }
    }

    private function createOrderHistory(
        int $index,
        int $orderId,
        string $status,
        ?string $subStatus,
        string $masuk,
        ?string $completedAt,
        bool $voided,
    ): void {
        $sequence = match ($status) {
            'menunggu' => ['menunggu'],
            'diproses' => ['menunggu', 'diproses'],
            'finishing' => ['menunggu', 'diproses', 'finishing'],
            'selesai' => ['menunggu', 'diproses', 'finishing', 'selesai'],
            'dibatalkan' => $voided ? ['menunggu', 'dibatalkan'] : ['menunggu', 'dibatalkan'],
            default => ['menunggu'],
        };

        if ($subStatus === 'siap_diambil') {
            $sequence[] = 'finishing';
        }

        foreach ($sequence as $step => $target) {
            $previous = $step === 0 ? null : $sequence[$step - 1];
            $moment = CarbonImmutable::parse($masuk)->addMinutes(10 * $step)->format('Y-m-d H:i:s');
            if ($target === 'selesai' && $completedAt !== null) {
                $moment = $completedAt;
            }
            $note = $target === 'finishing' && $subStatus === 'siap_diambil' && $step === count($sequence) - 1
                ? 'DEMO-DATA sub-status diubah menjadi siap_diambil; status utama tetap finishing.'
                : 'DEMO-DATA transisi status untuk pengujian.';

            DB::table('riwayat_status_pesanan')->insertGetId([
                'id_pesanan' => $orderId,
                'id_user' => $this->userIds['karyawan'],
                'status_sebelumnya' => $previous,
                'status_selanjutnya' => $target,
                'keterangan' => $note,
                'tanggal_perubahan' => $moment,
                'created_at' => $moment,
                'updated_at' => $moment,
            ], 'id_riwayat_status_pesanan');
            $this->created['riwayat_status_pesanan'] = ($this->created['riwayat_status_pesanan'] ?? 0) + 1;
        }
    }

    private function createProcess(
        int $index,
        int $orderId,
        int $detailId,
        string $status,
        string $masuk,
        ?string $completedAt,
    ): void {
        if (! in_array($status, ['diproses', 'finishing', 'selesai'], true)) {
            return;
        }

        $processStatus = match ($status) {
            'diproses' => 'pencucian',
            'finishing' => 'finishing',
            'selesai' => 'selesai',
        };
        $start = CarbonImmutable::parse($masuk)->addMinutes(30)->format('Y-m-d H:i:s');
        $finish = $processStatus === 'selesai' ? $completedAt : null;

        $processId = DB::table('proses_laundry')->insertGetId([
            'id_detail_pesanan' => $detailId,
            'id_user' => $this->userIds['karyawan'],
            'status_proses' => $processStatus,
            'mulai_proses' => $start,
            'selesai_proses' => $finish,
            'catatan' => 'DEMO-DATA proses laundry untuk pengujian antrean.',
            'created_at' => $start,
            'updated_at' => $finish ?? $start,
        ], 'id_proses_laundry');
        $this->created['proses_laundry'] = ($this->created['proses_laundry'] ?? 0) + 1;

        $steps = ['menunggu', 'pencucian'];
        if (in_array($processStatus, ['finishing', 'selesai'], true)) {
            $steps[] = 'pengeringan';
            $steps[] = 'finishing';
        }
        if ($processStatus === 'selesai') {
            $steps[] = 'selesai';
        }
        foreach ($steps as $step => $target) {
            $moment = CarbonImmutable::parse($start)->addMinutes(15 * $step)->format('Y-m-d H:i:s');
            if ($target === 'selesai' && $finish !== null) {
                $moment = $finish;
            }
            DB::table('riwayat_proses_laundry')->insertGetId([
                'id_proses_laundry' => $processId,
                'id_user' => $this->userIds['karyawan'],
                'status_sebelumnya' => $step === 0 ? null : $steps[$step - 1],
                'status_selanjutnya' => $target,
                'keterangan' => 'DEMO-DATA riwayat proses.',
                'tanggal_perubahan' => $moment,
                'created_at' => $moment,
                'updated_at' => $moment,
            ], 'id_riwayat_proses_laundry');
            $this->created['riwayat_proses_laundry'] = ($this->created['riwayat_proses_laundry'] ?? 0) + 1;
        }
    }

    private function createPaymentsForOrder(int $index, int $orderId, float $total, string $masuk, int $month, int $day): void
    {
        $methodId = $this->methodIdFor($index);
        $methodCode = $this->methodCodes[$methodId];
        $paidAt = CarbonImmutable::parse($masuk)->addHours(2)->format('Y-m-d H:i:s');

        if (in_array($index, [45, 46, 47, 48, 49, 51, 52], true)) {
            $this->createSpecialAttempt($index, $orderId, $total, $methodId, $methodCode, $paidAt);
        } elseif ($index === 18) {
            $first = $this->money($total * 0.4);
            $this->createSuccessfulPayment($index, $orderId, $first, $methodId, $methodCode, $paidAt, 'dp', 'a');
            $this->createSuccessfulPayment($index, $orderId, $this->money($total - $first), $methodId, $methodCode, CarbonImmutable::parse($paidAt)->addDay()->format('Y-m-d H:i:s'), 'pelunasan', 'b');
        } elseif ($index === 44) {
            $this->createSuccessfulPayment($index, $orderId, $total, $methodId, $methodCode, $paidAt, 'pelunasan', 'a', 5000.0);
        } elseif ($status = $this->orderHasPayment($index, $month)) {
            $this->createSuccessfulPayment($index, $orderId, $total, $methodId, $methodCode, $paidAt, 'pelunasan', 'a');
        }

        $applied = (float) DB::table('pembayaran')
            ->where('id_pesanan', $orderId)
            ->where('status_pembayaran', 'berhasil')
            ->whereNull('void_at')
            ->sum('amount_applied');
        $applied = $this->money($applied);
        $piutang = $this->money(max(0.0, $total - $applied));
        $status = $applied > $total ? 'lebih' : ($piutang === 0.0 ? 'seimbang' : 'kurang');

        DB::table('payment_reconciliations')->insertGetId([
            'id_pesanan' => $orderId,
            'total_harga' => $total,
            'total_applied' => $applied,
            'piutang' => $piutang,
            'status' => $status,
            'calculated_at' => $paidAt,
            'metadata' => json_encode(['marker' => self::IDENTITY, 'order_index' => $index]),
            'created_at' => $paidAt,
            'updated_at' => $paidAt,
        ], 'id_rekonsiliasi');
        $this->created['payment_reconciliations'] = ($this->created['payment_reconciliations'] ?? 0) + 1;
    }

    private function orderHasPayment(int $index, int $month): bool
    {
        // Orders with special payment states are handled by createSpecialAttempt.
        // Every remaining order has at least one successful payment; unpaid
        // receivables are represented by the explicit special cases.
        return true;
    }

    private function methodIdFor(int $index): int
    {
        $codes = ['tunai', 'transfer_bank', 'qris'];
        $code = $codes[$index % 3];
        foreach ($this->methodCodes as $id => $methodCode) {
            if ($methodCode === $code) {
                return $id;
            }
        }

        throw new \LogicException('Metode pembayaran demo tidak ditemukan.');
    }

    private function createSuccessfulPayment(
        int $index,
        int $orderId,
        float $amount,
        int $methodId,
        string $methodCode,
        string $paidAt,
        string $jenis,
        string $suffix,
        float $overpay = 0.0,
    ): int {
        $received = $this->money($amount + $overpay);
        $idempotency = $this->uuid(sprintf('pay-%03d-%s', $index, $suffix));
        $attemptId = $this->uuid(sprintf('attempt-%03d-%s', $index, $suffix));
        $payload = [
            'id_pesanan' => $orderId,
            'id_metode_pembayaran' => $methodId,
            'jumlah_bayar' => $amount,
            'amount_received' => $received,
            'jenis_pembayaran' => $jenis,
            'catatan' => 'DEMO-DATA pembayaran berhasil',
            'parent_attempt_id' => null,
            'idempotency_key' => $idempotency,
        ];
        ksort($payload);
        $hash = hash('sha256', json_encode($payload, JSON_UNESCAPED_SLASHES));

        $paymentId = DB::table('pembayaran')->insertGetId([
            'id_pesanan' => $orderId,
            'id_metode_pembayaran' => $methodId,
            'kode_metode' => $methodCode,
            'id_user' => $this->userIds['karyawan'],
            'kode_pembayaran' => sprintf('DEMO-PAY-%03d-%s', $index, strtoupper($suffix)),
            'idempotency_key' => $idempotency,
            'id_percobaan' => $attemptId,
            'parent_attempt_id' => null,
            'attempt_no' => 1,
            'is_latest_attempt' => 1,
            'sumber' => 'v2',
            'payload_hash' => $hash,
            'amount_received' => $received,
            'amount_applied' => $amount,
            'change_amount' => $overpay,
            'jumlah_bayar' => $amount,
            'jenis_pembayaran' => $jenis,
            'status_pembayaran' => 'berhasil',
            'tanggal_pembayaran' => $paidAt,
            'catatan' => 'DEMO-DATA pembayaran berhasil untuk manual testing.',
            'created_at' => $paidAt,
            'updated_at' => $paidAt,
            'verified_at' => $paidAt,
            'verified_by' => $methodCode === 'tunai' ? $this->userIds['karyawan'] : $this->userIds['admin'],
        ], 'id_pembayaran');
        $this->created['pembayaran'] = ($this->created['pembayaran'] ?? 0) + 1;
        $this->paymentIds[sprintf('%d-%s', $index, $suffix)] = $paymentId;

        $this->createPaymentEvent($paymentId, $orderId, 'created', null, 'menunggu', $this->userIds['karyawan'], $paidAt, 'DEMO-DATA percobaan dibuat.');
        $this->createPaymentEvent($paymentId, $orderId, 'verified', 'menunggu', 'berhasil', $this->userIds['admin'], $paidAt, 'DEMO-DATA pembayaran diverifikasi.');
        $this->createAudit('pembayaran', $paymentId, 'payment_verified', $this->userIds['admin'], $paidAt, [
            'kode_pembayaran' => sprintf('DEMO-PAY-%03d-%s', $index, strtoupper($suffix)),
            'amount_applied' => $amount,
            'marker' => self::IDENTITY,
        ]);

        return $paymentId;
    }

    private function createSpecialAttempt(int $index, int $orderId, float $total, int $methodId, string $methodCode, string $paidAt): void
    {
        // Explicit non-tunai methods so each payment state has a realistic method.
        $transferId = $this->methodIdByCode('transfer_bank');
        $qrisId = $this->methodIdByCode('qris');
        $cashId = $this->methodIdByCode('tunai');

        if ($index === 45) {
            // Still pending; expires_at is in the future relative to the demo build date.
            $this->insertAttempt($index, $orderId, $total, $qrisId, 'qris', 'menunggu', $paidAt, [
                'expires_at' => $this->dbTime('2026-12-05 23:59:00'),
            ], 'a');
            return;
        }

        if ($index === 46) {
            $this->insertAttempt($index, $orderId, $total, $transferId, 'transfer_bank', 'kedaluwarsa', $paidAt, [
                'expires_at' => $this->dbTime('2026-11-20 10:00:00'),
                'expired_at' => $this->dbTime('2026-11-20 10:05:00'),
                'expired_by' => $this->userIds['admin'],
            ], 'a', 'expired');
            return;
        }

        if ($index === 47) {
            $rejected = $this->insertAttempt($index, $orderId, $total, $transferId, 'transfer_bank', 'dibatalkan', $paidAt, [
                'rejected_at' => $this->dbTime('2026-11-22 11:30:00'),
                'rejected_by' => $this->userIds['admin'],
                'rejection_reason' => 'DEMO-DATA bukti transfer tidak terbaca; dibuat retry.',
            ], 'a', 'rejected');
            $this->insertAttempt(
                $index,
                $orderId,
                $total,
                $qrisId,
                'qris',
                'berhasil',
                $this->dbTime('2026-11-22 12:00:00'),
                [
                    'parent_attempt_id' => $rejected,
                    'attempt_no' => 2,
                    'is_latest_attempt' => 1,
                    'verified_at' => $this->dbTime('2026-11-22 12:05:00'),
                    'verified_by' => $this->userIds['admin'],
                ],
                'b',
                'retried',
                $rejected,
            );
            DB::table('pembayaran')->where('id_pembayaran', $rejected)->update(['is_latest_attempt' => 0]);
            return;
        }

        if ($index === 48) {
            // finishing + siap_diambil, sengaja belum dibayar (piutang).
            return;
        }

        if ($index === 51) {
            // Unmapped customer order, sengaja belum ada pembayaran.
            return;
        }

        if ($index === 52) {
            $first = $this->money($total * 0.3);
            $this->createSuccessfulPayment($index, $orderId, $first, $cashId, 'tunai', $paidAt, 'dp', 'a');
            return;
        }

        if ($index === 49) {
            $this->createSuccessfulPayment($index, $orderId, $total, $cashId, 'tunai', $paidAt, 'pelunasan', 'a', 5000.0);
        }
    }

    private function insertAttempt(
        int $index,
        int $orderId,
        float $amount,
        int $methodId,
        string $methodCode,
        string $status,
        string $paidAt,
        array $overrides,
        string $suffix,
        ?string $terminalEvent = null,
        ?int $parentId = null,
    ): int {
        $idempotency = $this->uuid(sprintf('pay-%03d-%s', $index, $suffix));
        $attemptId = $this->uuid(sprintf('attempt-%03d-%s', $index, $suffix));
        $payload = [
            'id_pesanan' => $orderId,
            'id_metode_pembayaran' => $methodId,
            'jumlah_bayar' => $amount,
            'amount_received' => $amount,
            'jenis_pembayaran' => 'pelunasan',
            'catatan' => 'DEMO-DATA percobaan pembayaran',
            'parent_attempt_id' => $parentId,
            'idempotency_key' => $idempotency,
        ];
        ksort($payload);
        $hash = hash('sha256', json_encode($payload, JSON_UNESCAPED_SLASHES));

        $row = [
            'id_pesanan' => $orderId,
            'id_metode_pembayaran' => $methodId,
            'kode_metode' => $methodCode,
            'id_user' => $this->userIds['karyawan'],
            'kode_pembayaran' => sprintf('DEMO-PAY-%03d-%s', $index, strtoupper($suffix)),
            'idempotency_key' => $idempotency,
            'id_percobaan' => $attemptId,
            'parent_attempt_id' => $parentId,
            'attempt_no' => $overrides['attempt_no'] ?? 1,
            'is_latest_attempt' => $overrides['is_latest_attempt'] ?? 1,
            'sumber' => 'v2',
            'payload_hash' => $hash,
            'amount_received' => $amount,
            'amount_applied' => $status === 'berhasil' ? $amount : 0,
            'change_amount' => 0,
            'jumlah_bayar' => $amount,
            'jenis_pembayaran' => 'pelunasan',
            'status_pembayaran' => $status,
            'tanggal_pembayaran' => $paidAt,
            'catatan' => 'DEMO-DATA percobaan pembayaran untuk manual testing.',
            'created_at' => $paidAt,
            'updated_at' => $paidAt,
        ];
        foreach (['expires_at', 'expired_at', 'expired_by', 'verified_at', 'verified_by', 'rejected_at', 'rejected_by', 'rejection_reason'] as $key) {
            if (array_key_exists($key, $overrides)) {
                $row[$key] = $overrides[$key];
            }
        }

        $paymentId = DB::table('pembayaran')->insertGetId($row, 'id_pembayaran');
        $this->created['pembayaran'] = ($this->created['pembayaran'] ?? 0) + 1;
        $this->paymentIds[sprintf('%d-%s', $index, $suffix)] = $paymentId;

        $this->createPaymentEvent($paymentId, $orderId, 'created', null, 'menunggu', $this->userIds['karyawan'], $paidAt, 'DEMO-DATA percobaan dibuat.');
        if ($terminalEvent === 'expired') {
            $this->createPaymentEvent($paymentId, $orderId, 'expired', 'menunggu', 'kedaluwarsa', $this->userIds['admin'], $row['expired_at'], 'DEMO-DATA pembayaran kedaluwarsa.');
        }
        if ($terminalEvent === 'rejected') {
            $this->createPaymentEvent($paymentId, $orderId, 'rejected', 'menunggu', 'dibatalkan', $this->userIds['admin'], $row['rejected_at'], 'DEMO-DATA pembayaran ditolak.');
        }
        if ($terminalEvent === 'retried') {
            $this->createPaymentEvent($paymentId, $orderId, 'retried', null, 'menunggu', $this->userIds['karyawan'], $paidAt, 'DEMO-DATA pembayaran ulang dari attempt ditolak.');
            $this->createPaymentEvent($paymentId, $orderId, 'verified', 'menunggu', 'berhasil', $this->userIds['admin'], $row['verified_at'], 'DEMO-DATA retry diverifikasi.');
        }

        return $paymentId;
    }

    private function createPaymentEvent(
        int $paymentId,
        int $orderId,
        string $action,
        ?string $before,
        string $after,
        int $actor,
        string $occurredAt,
        string $reason,
    ): void {
        DB::table('payment_attempt_events')->insertGetId([
            'id_pembayaran' => $paymentId,
            'id_pesanan' => $orderId,
            'action' => $action,
            'status_sebelumnya' => $before,
            'status_selanjutnya' => $after,
            'actor_id' => $actor,
            'actor_name' => 'DEMO-DATA '.($actor === $this->userIds['admin'] ? 'Administrator' : 'Karyawan Laundry'),
            'reason' => $reason,
            'metadata' => json_encode(['marker' => self::IDENTITY]),
            'occurred_at' => $occurredAt,
            'created_at' => $occurredAt,
            'updated_at' => $occurredAt,
        ], 'id_attempt_event');
        $this->created['payment_attempt_events'] = ($this->created['payment_attempt_events'] ?? 0) + 1;
    }

    private function methodIdByCode(string $code): int
    {
        foreach ($this->methodCodes as $id => $methodCode) {
            if ($methodCode === $code) {
                return $id;
            }
        }

        throw new \LogicException('Metode pembayaran '.$code.' tidak ditemukan.');
    }

    private function createTasks(): void
    {
        $specs = [
            [0, 'penjemputan', 'selesai', 'kurir', 'DEMO-REG-KC-01', 15000],
            [1, 'pengantaran', 'selesai', 'kurir_2', 'DEMO-REG-KC-02', 20000],
            [2, 'penjemputan', 'selesai', 'kurir_2', 'DEMO-REG-KC-03', 18000],
            [3, 'pengantaran', 'selesai', 'kurir', 'DEMO-REG-KC-04', 25000],
            [6, 'penjemputan', 'selesai', 'kurir', 'DEMO-REG-KC-01', 12000],
            [9, 'pengantaran', 'selesai', 'kurir_2', 'DEMO-REG-KC-02', 22000],
            [18, 'penjemputan', 'selesai', 'kurir_2', 'DEMO-REG-KC-03', 16000],
            [27, 'pengantaran', 'selesai', 'kurir', 'DEMO-REG-KC-04', 19000],
            [36, 'penjemputan', 'selesai', 'kurir', 'DEMO-REG-KC-01', 14000],
            [44, 'pengantaran', 'selesai', 'kurir_2', 'DEMO-REG-KC-02', 21000],
            [45, 'penjemputan', 'menunggu_verifikasi', null, 'DEMO-REG-KC-01', null],
            [46, 'pengantaran', 'menunggu', null, 'DEMO-REG-KC-02', null],
            [47, 'penjemputan', 'menuju_lokasi', 'kurir', 'DEMO-REG-KC-03', null],
            [48, 'pengantaran', 'ditugaskan', 'kurir_2', 'DEMO-REG-KC-04', null],
            [49, 'penjemputan', 'selesai', 'kurir', 'DEMO-REG-KC-01', 17000],
            [52, 'pengantaran', 'gagal', 'kurir_2', 'DEMO-REG-KC-02', 13000],
        ];

        foreach ($specs as $position => [$orderIndex, $kind, $status, $courier, $district, $cost]) {
            $order = DB::table('pesanan')->where('id_pesanan', $this->orderIds[$orderIndex])->first();
            $isLanding = in_array($orderIndex, [45, 46], true);
            $createdAt = CarbonImmutable::parse($order->tanggal_masuk)->addMinutes(45)->format('Y-m-d H:i:s');
            $verifiedAt = $status === 'menunggu_verifikasi' ? null : CarbonImmutable::parse($createdAt)->addMinutes(10)->format('Y-m-d H:i:s');
            $finishedAt = in_array($status, ['selesai', 'gagal'], true)
                ? CarbonImmutable::parse($createdAt)->addHours(3)->format('Y-m-d H:i:s')
                : null;

            $taskId = DB::table('antar_jemput')->insertGetId([
                'id_pesanan' => $this->orderIds[$orderIndex],
                'sumber' => $isLanding ? 'landing' : 'internal',
                'landing_reference' => $isLanding ? sprintf('DEMO-LAND-%03d', $orderIndex) : null,
                'id_kurir' => $courier === null ? null : $this->userIds[$courier],
                'jenis_antar_jemput' => $kind,
                'status_antar_jemput' => $status,
                'alamat_tujuan' => $order->alamat ?? 'Jl. Mawar Indah No. 99, DEMO-DATA',
                'provinsi_code' => 'DEMO-REG-PV-01',
                'kota_kabupaten_code' => $order->kota_kabupaten_code,
                'kecamatan_code' => $district,
                'nama_penerima' => $order->nama_pelanggan,
                'no_hp_penerima' => $order->no_hp,
                'jadwal' => CarbonImmutable::parse($createdAt)->addDay()->format('Y-m-d H:i:s'),
                'biaya_aktual' => $cost,
                'tanggal_selesai' => $finishedAt,
                'catatan' => 'DEMO-DATA tugas antar-jemput untuk manual testing.',
                'created_at' => $createdAt,
                'updated_at' => $finishedAt ?? $createdAt,
                'verified_at' => $verifiedAt,
                'verified_by' => $verifiedAt === null ? null : $this->userIds['karyawan'],
                'void_at' => $orderIndex === 49 ? CarbonImmutable::parse($createdAt)->addHours(4)->format('Y-m-d H:i:s') : null,
                'void_by' => $orderIndex === 49 ? $this->userIds['owner'] : null,
                'void_reason' => $orderIndex === 49 ? 'DEMO-DATA tugas dibatalkan; biaya tetap berlaku.' : null,
            ], 'id_antar_jemput');
            $this->created['antar_jemput'] = ($this->created['antar_jemput'] ?? 0) + 1;

            $history = ['menunggu_verifikasi'];
            if ($status !== 'menunggu_verifikasi') {
                $history[] = 'menunggu';
            }
            if (in_array($status, ['ditugaskan', 'menuju_lokasi', 'selesai', 'gagal'], true)) {
                $history[] = 'ditugaskan';
            }
            if (in_array($status, ['menuju_lokasi', 'selesai'], true)) {
                $history[] = 'menuju_lokasi';
            }
            if ($status === 'selesai') {
                $history[] = $kind === 'penjemputan' ? 'pakaian_sampai_laundry' : 'barang_diantar';
                $history[] = 'selesai';
            }
            if ($status === 'gagal') {
                $history[] = 'gagal';
            }
            foreach ($history as $step => $target) {
                $moment = CarbonImmutable::parse($createdAt)->addMinutes(10 * $step)->format('Y-m-d H:i:s');
                if ($target === 'selesai' && $finishedAt !== null) {
                    $moment = $finishedAt;
                }
                DB::table('riwayat_antar_jemput')->insertGetId([
                    'id_antar_jemput' => $taskId,
                    'id_user' => $courier === null ? $this->userIds['karyawan'] : $this->userIds[$courier],
                    'status_sebelumnya' => $step === 0 ? null : $history[$step - 1],
                    'status_selanjutnya' => $target,
                    'keterangan' => 'DEMO-DATA riwayat tugas.',
                    'tanggal_perubahan' => $moment,
                    'created_at' => $moment,
                    'updated_at' => $moment,
                ], 'id_riwayat_antar_jemput');
                $this->created['riwayat_antar_jemput'] = ($this->created['riwayat_antar_jemput'] ?? 0) + 1;
            }

            if ($cost !== null) {
                $this->createAutomaticExpense($taskId, $kind, $cost, $orderIndex, $finishedAt ?? $createdAt);
            }
        }
    }

    private function createAutomaticExpense(int $taskId, string $kind, float $cost, int $orderIndex, string $dateTime): void
    {
        $categoryCode = $kind === 'penjemputan' ? 'DEMO-CAT-BBM' : 'DEMO-CAT-PARKIR';
        $date = CarbonImmutable::parse($dateTime)->format('Y-m-d');
        $cancelled = $orderIndex === 52;

        $expenseId = DB::table('pengeluaran')->insertGetId([
            'kode_pengeluaran' => sprintf('DEMO-EXP-A%03d', $taskId),
            'kategori' => $categoryCode === 'DEMO-CAT-BBM' ? 'BBM Kurir' : 'Parkir Kurir',
            'kategori_id' => $this->categoryIds[$categoryCode],
            'source_type' => 'antar_jemput',
            'source_id' => $taskId,
            'source_component' => 'biaya_aktual',
            'is_automatic' => 1,
            'status_pengeluaran' => $cancelled ? 'dibatalkan' : 'berlaku',
            'biaya_benar_dikeluarkan' => 1,
            'tidak_dapat_dikembalikan' => 1,
            'bukti_biaya' => sprintf('DEMO-DATA/BUKTI-TASK-%03d', $taskId),
            'duplicate_key' => sprintf('antar_jemput:%d:biaya_aktual', $taskId),
            'deskripsi' => 'DEMO-DATA biaya otomatis tugas antar-jemput.',
            'jumlah' => $cost,
            'tanggal' => $date,
            'id_user' => $this->userIds['owner'],
            'created_at' => $dateTime,
            'updated_at' => $dateTime,
            'status_changed_at' => $cancelled ? $dateTime : null,
            'status_changed_by' => $cancelled ? $this->userIds['owner'] : null,
            'status_reason' => $cancelled ? 'DEMO-DATA tugas gagal; biaya dibatalkan untuk pengujian RPT-14.' : null,
        ], 'id_pengeluaran');
        $this->created['pengeluaran'] = ($this->created['pengeluaran'] ?? 0) + 1;

        $this->createExpenseHistory($expenseId, $cancelled ? 'dibatalkan' : 'berlaku', $dateTime, $cost, true);
        if ($cancelled) {
            $this->createExpenseHistory($expenseId, 'dibatalkan', $dateTime, $cost, true, 'berlaku');
        }
    }

    private function createManualExpenses(): void
    {
        $specs = [
            ['DEMO-CAT-DETERGEN', 85000, '2026-06-10', 'Pembelian deterjen bulan Juni', false, false],
            ['DEMO-CAT-PLASTIK', 35000, '2026-06-22', 'Plastik kemasan Juni', false, false],
            ['DEMO-CAT-LISTRIK', 120000, '2026-07-08', 'Tagihan listrik Juli', false, false],
            ['DEMO-CAT-LAIN', 25000, '2026-07-19', 'Perbaikan mesin cuci', true, false],
            ['DEMO-CAT-DETERGEN', 95000, '2026-08-11', 'Pembelian deterjen Agustus', false, false],
            ['DEMO-CAT-PLASTIK', 40000, '2026-08-25', 'Plastik kemasan Agustus', false, false],
            ['DEMO-CAT-LISTRIK', 135000, '2026-09-07', 'Tagihan listrik September', false, false],
            ['DEMO-CAT-LAIN', 30000, '2026-09-18', 'Ongkos servis pengering', false, true],
            ['DEMO-CAT-DETERGEN', 90000, '2026-10-12', 'Pembelian deterjen Oktober', false, false],
            ['DEMO-CAT-LISTRIK', 130000, '2026-11-05', 'Tagihan listrik November', false, false],
            ['DEMO-CAT-PLASTIK', 45000, '2026-11-20', 'Plastik kemasan November', false, false],
        ];

        foreach ($specs as $index => [$categoryCode, $amount, $date, $description, $cancelled, $voided]) {
            $fullDescription = 'DEMO-DATA '.$description;
            $duplicateKey = $this->manualDuplicateKey($this->categoryIds[$categoryCode], (float) $amount, $date, $fullDescription);
            $createdAt = $this->dbTime($date.' 09:00:00');

            $expenseId = DB::table('pengeluaran')->insertGetId([
                'kode_pengeluaran' => sprintf('DEMO-EXP-M%03d', $index + 1),
                'kategori' => DB::table('expense_categories')->where('id_kategori', $this->categoryIds[$categoryCode])->value('nama_kategori'),
                'kategori_id' => $this->categoryIds[$categoryCode],
                'source_type' => null,
                'source_id' => null,
                'source_component' => null,
                'is_automatic' => 0,
                'status_pengeluaran' => $cancelled ? 'dibatalkan' : 'berlaku',
                'biaya_benar_dikeluarkan' => 1,
                'tidak_dapat_dikembalikan' => $description === 'Perbaikan mesin cuci' ? 0 : 1,
                'bukti_biaya' => sprintf('DEMO-DATA/BUKTI-EXP-M%03d', $index + 1),
                'duplicate_key' => $duplicateKey,
                'deskripsi' => $fullDescription,
                'jumlah' => $amount,
                'tanggal' => $date,
                'id_user' => $this->userIds['owner'],
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
                'status_changed_at' => $cancelled ? $this->dbTime($date.' 10:00:00') : null,
                'status_changed_by' => $cancelled ? $this->userIds['owner'] : null,
                'status_reason' => $cancelled ? 'DEMO-DATA pengeluaran dibatalkan untuk pengujian Q-12.5.' : null,
                'void_at' => $voided ? $this->dbTime($date.' 11:00:00') : null,
                'void_by' => $voided ? $this->userIds['owner'] : null,
                'void_reason' => $voided ? 'DEMO-DATA pengeluaran di-void untuk RPT-12.' : null,
            ], 'id_pengeluaran');
            $this->created['pengeluaran'] = ($this->created['pengeluaran'] ?? 0) + 1;

            $this->createExpenseHistory($expenseId, $cancelled ? 'dibatalkan' : 'berlaku', $createdAt, (float) $amount, true);
            if ($cancelled) {
                $this->createExpenseHistory($expenseId, 'dibatalkan', $this->dbTime($date.' 10:00:00'), (float) $amount, true, 'berlaku');
            }
        }
    }

    private function manualDuplicateKey(int $categoryId, float $amount, string $date, string $description): string
    {
        $parts = ['manual', '-', '-', '-', (string) $categoryId, number_format($amount, 2, '.', ''), $date, $description];

        return 'manual:'.hash('sha256', implode('|', $parts));
    }

    private function createExpenseHistory(
        int $expenseId,
        string $status,
        string $occurredAt,
        float $amount,
        bool $incurred,
        ?string $previous = null,
    ): void {
        DB::table('expense_status_histories')->insertGetId([
            'id_pengeluaran' => $expenseId,
            'status_sebelumnya' => $previous,
            'status_selanjutnya' => $status,
            'biaya_benar_dikeluarkan' => $incurred ? 1 : 0,
            'tidak_dapat_dikembalikan' => 1,
            'bukti_biaya' => sprintf('DEMO-DATA/BUKTI-EXP-%03d', $expenseId),
            'reason' => 'DEMO-DATA riwayat status pengeluaran.',
            'actor_id' => $this->userIds['owner'],
            'actor_name' => 'Owner Laundry (Demo)',
            'occurred_at' => $occurredAt,
            'created_at' => $occurredAt,
            'updated_at' => $occurredAt,
        ], 'id_expense_status_history');
        $this->created['expense_status_histories'] = ($this->created['expense_status_histories'] ?? 0) + 1;
    }

    private function createRefunds(): void
    {
        $specs = [
            [5, 'a', 'pembayaran', 0.6, 'dibayarkan', '2026-06-20', 'bukti_transfer', 'DEMO-DATA/BUKTI-REF-001', 'DEMO-REF-001'],
            [17, 'a', 'pembayaran', 1.0, 'diajukan', null, null, null, 'DEMO-REF-002'],
            [29, 'a', 'pembayaran', 0.5, 'disetujui', null, null, null, 'DEMO-REF-003'],
            [46, 'a', 'expired_funds', null, 'dibayarkan', '2026-11-26', 'bukti_transfer', 'DEMO-DATA/BUKTI-EXPIRED-046', 'DEMO-REF-004'],
            [41, 'a', 'pembayaran', 0.25, 'ditolak', null, null, null, 'DEMO-REF-005'],
        ];

        foreach ($specs as [$orderIndex, $suffix, $kind, $ratio, $status, $paidDate, $evidenceType, $evidenceReference, $code]) {
            $orderId = $this->orderIds[$orderIndex];
            $paymentId = $this->paymentIds[sprintf('%d-%s', $orderIndex, $suffix)] ?? null;
            $order = DB::table('pesanan')->where('id_pesanan', $orderId)->first();
            $payment = $paymentId === null ? null : DB::table('pembayaran')->where('id_pembayaran', $paymentId)->first();
            $requestedAt = CarbonImmutable::parse($order->tanggal_masuk)->addDays(2)->format('Y-m-d H:i:s');

            if ($kind === 'expired_funds') {
                $nominal = 75000.0;
                $verifiedAmount = 75000.0;
                $alasan = 'DEMO-DANA KEDALUWARSA dana masuk setelah pembayaran kedaluwarsa.';
            } else {
                $base = $payment === null ? (float) $order->total_harga : (float) $payment->amount_applied;
                $nominal = $this->money($base * ($ratio ?? 1.0));
                $verifiedAmount = null;
                $alasan = 'DEMO-DATA pembatalan pesanan; sebagian pembayaran dikembalikan.';
            }

            $approvedAt = in_array($status, ['disetujui', 'dibayarkan'], true)
                ? CarbonImmutable::parse($requestedAt)->addHours(2)->format('Y-m-d H:i:s')
                : null;
            $rejectedAt = $status === 'ditolak'
                ? CarbonImmutable::parse($requestedAt)->addHours(3)->format('Y-m-d H:i:s')
                : null;
            $paidAt = $status === 'dibayarkan' && $paidDate !== null ? $this->dbTime($paidDate.' 14:00:00') : null;

            $refundId = DB::table('refunds')->insertGetId([
                'kode_refund' => $code,
                'id_pesanan' => $orderId,
                'id_pembayaran' => $paymentId,
                'jenis_refund' => $kind,
                'nominal' => $nominal,
                'metode' => $payment === null ? 'tunai' : ($this->methodCodes[(int) $payment->id_metode_pembayaran] ?? 'tunai'),
                'status' => $status,
                'alasan' => $alasan,
                'evidence_type' => $evidenceType,
                'evidence_reference' => $evidenceReference,
                'evidence_detail' => $evidenceType === null ? null : 'DEMO-DATA bukti fiktif untuk pengujian expired_funds.',
                'verified_amount' => $verifiedAmount,
                'verified_at' => $verifiedAmount === null ? null : CarbonImmutable::parse($requestedAt)->addHours(1)->format('Y-m-d H:i:s'),
                'verified_by' => $verifiedAmount === null ? null : $this->userIds['owner'],
                'reference_number' => $status === 'dibayarkan' ? 'DEMO-REFNUM-'.substr($code, -3) : null,
                'requested_by' => $this->userIds['karyawan'],
                'approved_by' => $approvedAt === null ? null : $this->userIds['owner'],
                'approved_at' => $approvedAt,
                'rejected_by' => $rejectedAt === null ? null : $this->userIds['owner'],
                'rejected_at' => $rejectedAt,
                'paid_by' => $paidAt === null ? null : $this->userIds['owner'],
                'paid_at' => $paidAt,
                'created_at' => $requestedAt,
                'updated_at' => $paidAt ?? $approvedAt ?? $rejectedAt ?? $requestedAt,
            ], 'id_refund');
            $this->created['refunds'] = ($this->created['refunds'] ?? 0) + 1;

            $this->createRefundEvent($refundId, 'requested', null, 'diajukan', $this->userIds['karyawan'], $requestedAt);
            if ($approvedAt !== null) {
                $this->createRefundEvent($refundId, 'approved', 'diajukan', 'disetujui', $this->userIds['owner'], $approvedAt);
            }
            if ($rejectedAt !== null) {
                $this->createRefundEvent($refundId, 'rejected', 'diajukan', 'ditolak', $this->userIds['owner'], $rejectedAt);
            }
            if ($paidAt !== null) {
                $this->createRefundEvent($refundId, 'paid', 'disetujui', 'dibayarkan', $this->userIds['owner'], $paidAt);
            }
            $this->createAudit('refund', $refundId, 'refund_'.$status, $this->userIds['owner'], $paidAt ?? $requestedAt, [
                'kode_refund' => $code,
                'nominal' => $nominal,
                'marker' => self::IDENTITY,
            ]);
        }
    }

    private function createRefundEvent(int $refundId, string $action, ?string $before, string $after, int $actor, string $occurredAt): void
    {
        DB::table('refund_events')->insertGetId([
            'id_refund' => $refundId,
            'action' => $action,
            'status_sebelumnya' => $before,
            'status_selanjutnya' => $after,
            'actor_id' => $actor,
            'actor_name' => 'DEMO-DATA '.($actor === $this->userIds['owner'] ? 'Owner Laundry' : 'Karyawan Laundry'),
            'reason' => 'DEMO-DATA alur refund untuk manual testing.',
            'metadata' => json_encode(['marker' => self::IDENTITY]),
            'occurred_at' => $occurredAt,
            'created_at' => $occurredAt,
            'updated_at' => $occurredAt,
        ], 'id_refund_event');
        $this->created['refund_events'] = ($this->created['refund_events'] ?? 0) + 1;
    }

    private function createMappingReviews(): void
    {
        $reviews = [
            [51, '081377700077', 'Pelanggan Demo Belum Dipetakan', 22, 'perlu_ditinjau', null],
            [48, '081360000011', 'Sinta Maharani (Demo)', 0, 'disetujui', $this->userIds['admin']],
            [45, '081360000012', 'Rangga Prasetyo (Demo)', 1, 'ditolak', $this->userIds['admin']],
        ];

        foreach ($reviews as [$orderIndex, $phone, $sourceName, $candidateIndex, $status, $reviewer]) {
            $order = DB::table('pesanan')->where('id_pesanan', $this->orderIds[$orderIndex])->first();
            $createdAt = CarbonImmutable::parse($order->tanggal_masuk)->addMinutes(15)->format('Y-m-d H:i:s');
            $reviewedAt = $reviewer === null ? null : CarbonImmutable::parse($createdAt)->addHours(1)->format('Y-m-d H:i:s');

            DB::table('customer_mapping_reviews')->insertGetId([
                'id_pesanan' => $this->orderIds[$orderIndex],
                'no_hp' => $phone,
                'nama_sumber' => $sourceName,
                'candidate_customer_id' => $this->customerIds[$candidateIndex],
                'status' => $status,
                'alasan' => 'DEMO-DATA review pemetaan nomor pelanggan.',
                'created_by' => $this->userIds['karyawan'],
                'reviewed_by' => $reviewer,
                'reviewed_at' => $reviewedAt,
                'created_at' => $createdAt,
                'updated_at' => $reviewedAt ?? $createdAt,
            ], 'id_mapping_review');
            $this->created['customer_mapping_reviews'] = ($this->created['customer_mapping_reviews'] ?? 0) + 1;
        }
    }

    private function createFinalAuditTrail(): void
    {
        $this->createAudit('expense', 0, 'demo_dataset_built', $this->userIds['owner'], $this->dbTime('2026-11-29 08:00:00'), [
            'identity' => self::IDENTITY,
            'description' => 'DEMO-DATA dataset siap untuk manual testing.',
        ]);
    }

    private function createAudit(string $entityType, int $entityId, string $action, int $actor, string $occurredAt, array $after): void
    {
        $after['marker'] = self::IDENTITY;
        DB::table('bi_audit_trails')->insertGetId([
            'entity_type' => $entityType,
            'entity_id' => $entityId === 0 ? null : $entityId,
            'action' => $action,
            'actor_id' => $actor,
            'actor_name' => 'DEMO-DATA '.($actor === $this->userIds['owner'] ? 'Owner Laundry' : 'Petugas Laundry'),
            'reason' => 'DEMO-DATA aksi dummy untuk pengujian audit BI V2.',
            'before' => null,
            'after' => json_encode($after, JSON_UNESCAPED_SLASHES),
            'occurred_at' => $occurredAt,
            'created_at' => $occurredAt,
            'updated_at' => $occurredAt,
        ], 'id_audit');
        $this->created['bi_audit_trails'] = ($this->created['bi_audit_trails'] ?? 0) + 1;
    }

    private function dbTime(string $jakartaDateTime): string
    {
        return CarbonImmutable::parse($jakartaDateTime, 'Asia/Jakarta')
            ->setTimezone((string) config('app.timezone'))
            ->format('Y-m-d H:i:s');
    }

    private function money(float $value): float
    {
        return round($value, 2);
    }

    private function uuid(string $key): string
    {
        $hash = md5(self::IDENTITY.':'.$key);

        return substr($hash, 0, 8).'-'.substr($hash, 8, 4).'-4'.substr($hash, 13, 3)
            .'-'.dechex((hexdec($hash[16]) & 0x3) | 0x8).substr($hash, 17, 3)
            .'-'.substr($hash, 20, 12);
    }
}
