<?php

namespace Tests\Feature;

use App\Models\MetodePembayaran;
use App\Models\Pembayaran;
use App\Services\Financial\FinancialMetricsService;
use Database\Seeders\RolePermissionSeeder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\CoreApiTestCase;

/**
 * Regresi modul pembayaran:
 * - normalisasi metode (case/spasi/alias) tanpa mengubah data historis;
 * - agregasi tunggal untuk chart, legenda, jumlah transaksi, dan nominal;
 * - filter tabel pembayaran yang dapat dikombinasikan;
 * - ekspor .xlsx menghormati filter dan mengecualikan void;
 * - akses ekspor Owner-only (Admin/Karyawan 403).
 */
final class PaymentMethodNormalizationAndFilterTest extends CoreApiTestCase
{
    private array $master;

    protected function setUp(): void
    {
        parent::setUp();
        $this->master = $this->seedMasterData();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_legacy_code_case_and_whitespace_variants_merge_into_one_bucket(): void
    {
        $order = $this->orderWithLines([['harga' => 100000, 'jumlah' => 1]], ['status_pesanan' => 'selesai']);

        // Skenario bug lama: id_metode_pembayaran sama, tetapi kode_metode
        // historis berbeda case/spasi sehingga dulu terpecah jadi beberapa baris.
        foreach ([['tunai', 30000], ['Tunai', 20000], ['  TUNAI  ', 10000]] as [$kode, $amount]) {
            Pembayaran::factory()->create([
                'id_pesanan' => $order->id_pesanan,
                'id_metode_pembayaran' => $this->master['cash']->id_metode_pembayaran,
                'kode_metode' => $kode,
                'status_pembayaran' => 'berhasil',
                'amount_received' => $amount,
                'amount_applied' => $amount,
                'change_amount' => 0,
                'tanggal_pembayaran' => now(),
            ]);
        }

        $breakdown = FinancialMetricsService::paymentMethodBreakdown();

        $this->assertCount(1, $breakdown['methods'], 'Variasi case/spasi harus menjadi satu metode.');
        $this->assertSame('tunai', $breakdown['methods'][0]['kode']);
        $this->assertSame('Tunai', $breakdown['methods'][0]['nama_metode']);
        $this->assertSame(3, $breakdown['methods'][0]['transactions']);
        $this->assertMoney(60000, $breakdown['methods'][0]['amount']);
    }

    public function test_two_master_methods_with_same_normalized_code_merge(): void
    {
        // Dua baris master berbeda yang secara semantik sama-sama Tunai.
        $cashAlias = MetodePembayaran::factory()->create(['nama_metode' => 'Cash', 'kode' => 'cash']);

        $orderA = $this->orderWithLines([['harga' => 50000, 'jumlah' => 1]], ['status_pesanan' => 'selesai']);
        $orderB = $this->orderWithLines([['harga' => 50000, 'jumlah' => 1]], ['status_pesanan' => 'selesai']);

        $this->successfulPayment($orderA, 40000, $this->master['cash'], 40000);
        $this->successfulPayment($orderB, 25000, $cashAlias, 25000);

        $breakdown = FinancialMetricsService::paymentMethodBreakdown();

        $tunai = collect($breakdown['methods'])->firstWhere('kode', 'tunai');

        $this->assertNotNull($tunai, 'Alias cash harus dinormalisasi ke tunai.');
        $this->assertSame(2, $tunai['transactions']);
        $this->assertMoney(65000, $tunai['amount']);
    }

    public function test_unknown_method_is_not_silently_remapped(): void
    {
        $voucher = MetodePembayaran::factory()->create(['nama_metode' => 'Voucher', 'kode' => 'voucher']);
        $order = $this->orderWithLines([['harga' => 30000, 'jumlah' => 1]], ['status_pesanan' => 'selesai']);
        $this->successfulPayment($order, 30000, $voucher, 30000);

        $breakdown = FinancialMetricsService::paymentMethodBreakdown();

        $bucket = collect($breakdown['methods'])->firstWhere('kode', 'voucher');
        $this->assertNotNull($bucket, 'Metode tak dikenal harus tetap tampil apa adanya.');
        $this->assertSame('Voucher', $bucket['nama_metode']);
        $this->assertMoney(30000, $bucket['amount']);
    }

    public function test_breakdown_total_and_transactions_match_net_cash(): void
    {
        $order = $this->orderWithLines([['harga' => 200000, 'jumlah' => 1]], ['status_pesanan' => 'selesai']);
        // Tunai dengan kembalian: diterima 120k, dialokasikan 100k, kembali 20k.
        $this->successfulPayment($order, 90000, $this->master['cash'], 120000);
        // Transfer tanpa kembalian.
        $this->successfulPayment($order, 50000, $this->master['transfer'], 50000);

        $breakdown = FinancialMetricsService::paymentMethodBreakdown();

        $expectedNet = 0.0;
        $expectedTrx = 0;
        foreach ($breakdown['methods'] as $method) {
            $expectedNet += $method['amount'];
            $expectedTrx += $method['transactions'];
        }

        $this->assertMoney($expectedNet, $breakdown['total']);
        $this->assertSame($expectedTrx, $breakdown['transactions']);
        // Tunai: received 120k - change 30k = net 90k. Transfer: 50k. Total 140k.
        $this->assertMoney(140000, $breakdown['total']);
    }

    public function test_void_payment_is_excluded_from_recap(): void
    {
        $owner = $this->userWithRole('owner');
        $order = $this->orderWithLines([['harga' => 100000, 'jumlah' => 1]], ['status_pesanan' => 'selesai']);
        $this->successfulPayment($order, 70000, $this->master['cash'], 70000);
        $void = $this->successfulPayment($order, 30000, $this->master['transfer'], 30000);
        $void->update(['void_at' => now()]);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/v1/finance/payment-method-recap?period=harian')
            ->assertOk()
            ->assertJsonPath('data.total', 70000)
            ->assertJsonPath('data.transactions', 1);
    }

    public function test_payment_list_combines_search_method_status_and_date_filters(): void
    {
        $owner = $this->userWithRole('owner');
        $order = $this->orderWithLines([['harga' => 100000, 'jumlah' => 1]], [
            'status_pesanan' => 'selesai',
            'nama_pelanggan' => 'Budi Santoso',
        ]);
        $target = $this->successfulPayment($order, 60000, $this->master['cash'], 60000);
        $target->update(['kode_pembayaran' => 'PAY-TARGET-001']);

        // Noise: metode, tanggal, dan pelanggan berbeda.
        $otherOrder = $this->orderWithLines([['harga' => 100000, 'jumlah' => 1]], [
            'status_pesanan' => 'selesai',
            'nama_pelanggan' => 'Siti Aminah',
        ]);
        $this->successfulPayment($otherOrder, 50000, $this->master['transfer'], 50000);

        $today = now()->toDateString();

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/v1/payments?'.http_build_query([
                'search' => 'Budi',
                'status_pembayaran' => 'berhasil',
                'id_metode_pembayaran' => $this->master['cash']->id_metode_pembayaran,
                'tanggal_mulai' => $today,
                'tanggal_selesai' => $today,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode_pembayaran', 'PAY-TARGET-001');
    }

    public function test_export_honors_method_filter_and_excludes_void(): void
    {
        $owner = $this->userWithRole('owner');
        $today = now()->toDateString();

        $order = $this->orderWithLines([['harga' => 200000, 'jumlah' => 1]], ['status_pesanan' => 'selesai']);
        $cash = $this->successfulPayment($order, 80000, $this->master['cash'], 80000);
        $cash->update(['kode_pembayaran' => 'PAY-CASH-OK']);
        $transferVoid = $this->successfulPayment($order, 40000, $this->master['transfer'], 40000);
        $transferVoid->update(['void_at' => now(), 'kode_pembayaran' => 'PAY-VOID']);
        $this->successfulPayment($order, 20000, $this->master['qris'], 20000);
        // Export melalui endpoint khusus pembayaran - sheet "Pembayaran".
        $kode = $this->exportPaymentCodes($owner, [
            "period" => "rentang",
            "tanggal_mulai" => $today,
            "tanggal_selesai" => $today,
            "id_metode_pembayaran" => $this->master["cash"]->id_metode_pembayaran,
        ]);
        $this->assertContains("PAY-CASH-OK", $kode);
        $this->assertNotContains("PAY-VOID", $kode, "Pembayaran void tidak boleh diekspor.");
        $this->assertCount(1, $kode, "Filter metode harus membatasi baris ekspor.");

        // Ringkasan pemasukan menggunakan financial export (sheet berbeda).
        $response = $this->actingAs($owner, "sanctum")
            ->get("/api/v1/finance/export?".http_build_query([
                "period" => "rentang",
                "tanggal_mulai" => $today,
                "tanggal_selesai" => $today,
                "id_metode_pembayaran" => $this->master["cash"]->id_metode_pembayaran,
            ]))
            ->assertOk();
        $book = $this->loadSpreadsheet($response->streamedContent());
        $summary = $book->getSheetByName("Ringkasan Pemasukan");
        $this->assertMoney(80000, (float) $summary->getCell("B6")->getValue());
    }

    public function test_export_honors_status_filter_and_still_excludes_void(): void
    {
        $owner = $this->userWithRole('owner');
        $today = now()->toDateString();
        $order = $this->orderWithLines([['harga' => 300000, 'jumlah' => 1]], ['status_pesanan' => 'selesai']);

        // Berhasil.
        $berhasil = $this->successfulPayment($order, 80000, $this->master['cash'], 80000);
        $berhasil->update(['kode_pembayaran' => 'PAY-BERHASIL']);

        // Menunggu (bukan void, status berbeda).
        Pembayaran::factory()->create([
            'id_pesanan' => $order->id_pesanan,
            'id_metode_pembayaran' => $this->master['transfer']->id_metode_pembayaran,
            'kode_metode' => 'transfer_bank',
            'kode_pembayaran' => 'PAY-MENUNGGU',
            'status_pembayaran' => 'menunggu',
            'amount_received' => 25000,
            'amount_applied' => 0,
            'change_amount' => 0,
            'tanggal_pembayaran' => now(),
        ]);

        // Berhasil tetapi dibatalkan (void): harus tetap dikecualikan.
        $void = $this->successfulPayment($order, 10000, $this->master['cash'], 10000);
        $void->update(['kode_pembayaran' => 'PAY-VOID', 'void_at' => now()]);

        // Export status=menunggu hanya memuat baris menunggu.
        $kodeMenunggu = $this->exportPaymentCodes($owner, [
            'period' => 'rentang',
            'tanggal_mulai' => $today,
            'tanggal_selesai' => $today,
            'status_pembayaran' => 'menunggu',
        ]);
        $this->assertSame(['PAY-MENUNGGU'], $kodeMenunggu);

        // Export status=berhasil hanya memuat baris berhasil, bukan void.
        $kodeBerhasil = $this->exportPaymentCodes($owner, [
            'period' => 'rentang',
            'tanggal_mulai' => $today,
            'tanggal_selesai' => $today,
            'status_pembayaran' => 'berhasil',
        ]);
        $this->assertSame(['PAY-BERHASIL'], $kodeBerhasil);
        $this->assertNotContains('PAY-VOID', $kodeBerhasil);
        $this->assertNotContains('PAY-MENUNGGU', $kodeBerhasil);
    }

    /**
     * "Semua Status" harus mengekspor semua pembayaran non-void (persis isi
     * tabel), sementara rekap dashboard tetap hanya menghitung yang berhasil.
     */
    public function test_export_all_statuses_excludes_void_and_summary_matches_detail(): void
    {
        $owner = $this->userWithRole('owner');
        $today = now()->toDateString();
        $order = $this->orderWithLines([['harga' => 300000, 'jumlah' => 1]], ['status_pesanan' => 'selesai']);

        $berhasil = $this->successfulPayment($order, 80000, $this->master['cash'], 80000);
        $berhasil->update(['kode_pembayaran' => 'PAY-BERHASIL']);

        Pembayaran::factory()->create([
            'id_pesanan' => $order->id_pesanan,
            'id_metode_pembayaran' => $this->master['transfer']->id_metode_pembayaran,
            'kode_metode' => 'transfer_bank',
            'kode_pembayaran' => 'PAY-MENUNGGU',
            'status_pembayaran' => 'menunggu',
            'amount_received' => 25000,
            'amount_applied' => 0,
            'change_amount' => 0,
            'tanggal_pembayaran' => now(),
        ]);

        $void = $this->successfulPayment($order, 10000, $this->master['qris'], 10000);
        $void->update(['kode_pembayaran' => 'PAY-VOID', 'void_at' => now()]);

        // Tanpa status_pembayaran = "Semua Status" (seperti tabel).
        $kodeSemua = $this->exportPaymentCodes($owner, [
            'period' => 'rentang',
            'tanggal_mulai' => $today,
            'tanggal_selesai' => $today,
        ]);
        sort($kodeSemua);
        $this->assertSame(['PAY-BERHASIL', 'PAY-MENUNGGU'], $kodeSemua, 'Semua status non-void harus diekspor.');
        $this->assertNotContains('PAY-VOID', $kodeSemua);

        // 'all' eksplisit juga sama.
        $kodeAll = $this->exportPaymentCodes($owner, [
            'period' => 'rentang',
            'tanggal_mulai' => $today,
            'tanggal_selesai' => $today,
            'status_pembayaran' => 'all',
        ]);
        sort($kodeAll);
        $this->assertSame(['PAY-BERHASIL', 'PAY-MENUNGGU'], $kodeAll);

        // Ringkasan memakai filter yang sama: 2 transaksi (bukan 1 atau 3).
        $response = $this->actingAs($owner, 'sanctum')
            ->get('/api/v1/finance/export?'.http_build_query([
                'period' => 'rentang',
                'tanggal_mulai' => $today,
                'tanggal_selesai' => $today,
            ]))
            ->assertOk();
        $book = $this->loadSpreadsheet($response->streamedContent());
        $summary = $book->getSheetByName('Ringkasan Pemasukan');
        $this->assertSame(2, (int) $summary->getCell('B7')->getValue(), 'Jumlah transaksi ringkasan harus sama dengan detail.');

        // Rekap dashboard tetap hanya berhasil + non-void.
        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/v1/finance/payment-method-recap?period=harian')
            ->assertOk()
            ->assertJsonPath('data.transactions', 1)
            ->assertJsonPath('data.total', 80000);
    }

    public function test_export_access_is_admin_and_owner_only(): void
    {
        $owner = $this->userWithRole('owner');
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');
        $kurir = $this->userWithRole('kurir');

        // P0 final: finance.view -> Admin & Owner boleh ekspor; Karyawan/Kurir tidak.
        $this->actingAs($owner, 'sanctum')->get('/api/v1/finance/export?period=rentang')->assertOk();
        $this->actingAs($admin, 'sanctum')->get('/api/v1/finance/export?period=rentang')->assertOk();
        $this->actingAs($karyawan, 'sanctum')->get('/api/v1/finance/export?period=rentang')->assertForbidden();
        $this->actingAs($kurir, 'sanctum')->get('/api/v1/finance/export?period=rentang')->assertForbidden();
    }

    /**
     * Unduh ekspor dan kembalikan daftar kode pembayaran pada sheet Pembayaran.
     *
     * @param  array<string, mixed>  $params
     * @return list<string>
     */
    /**
     * @return list<string>
     */
    private function exportPaymentCodes(\App\Models\User $owner, array $params): array
    {
        // Gunakan /payments/export karena sheet Pembayaran sekarang hanya ada di sana.
        $response = $this->actingAs($owner, 'sanctum')
            ->get('/api/v1/payments/export?'.http_build_query($params))
            ->assertOk();

        $book = $this->loadSpreadsheet($response->streamedContent());
        $sheet = $book->getSheetByName('Pembayaran');

        $codes = [];
        foreach ($sheet->rangeToArray('A6:A50') as $row) {
            if (isset($row[0]) && $row[0] !== null && $row[0] !== '') {
                $codes[] = (string) $row[0];
            }
        }

        return $codes;
    }

    private function loadSpreadsheet(string $binary): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $path = tempnam('/tmp/opencode', 'finance-export-').'.xlsx';
        file_put_contents($path, $binary);
        $book = IOFactory::load($path);
        @unlink($path);

        return $book;
    }
}