<?php

namespace Tests\Feature;

use App\Models\MetodePembayaran;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\Pesanan;
use App\Services\Financial\FinancialMetricsService;
use Database\Seeders\RolePermissionSeeder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\CoreApiTestCase;

final class FinanceExportAndRbacTest extends CoreApiTestCase
{
    private array $master;

    protected function setUp(): void
    {
        parent::setUp();
        $this->master = $this->seedMasterData();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_owner_can_export_finance_report(): void
    {
        $owner = $this->userWithRole('owner');
        $today = now()->toDateString();

        $order = $this->orderWithLines([['harga' => 100000, 'jumlah' => 1]], ['status_pesanan' => 'selesai']);
        $this->successfulPayment($order, 90000, $this->master['cash'], 100000); // 10k kembalian

        Pengeluaran::factory()->create([
            'kategori' => 'Listrik',
            'deskripsi' => 'Tagihan listrik',
            'jumlah' => 25000,
            'status_pengeluaran' => 'berlaku',
            'payment_status' => 'paid',
            'paid_amount' => 25000,
            'tanggal' => $today,
        ]);

        $response = $this->actingAs($owner, 'sanctum')
            ->get("/api/v1/finance/export?period=rentang&start_date={$today}&end_date={$today}")
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = tempnam('/tmp/opencode', 'finance-export-').'.xlsx';
        file_put_contents($path, $response->streamedContent());
        $book = IOFactory::load($path);
        @unlink($path);

        $this->assertSame(
            ['Ringkasan Pemasukan', 'Pengeluaran', 'Ringkasan Pengeluaran'],
            $book->getSheetNames(),
        );

        $summary = $book->getSheetByName('Ringkasan Pemasukan');
        $this->assertSame('Ringkasan Pemasukan', $summary->getCell('A1')->getValue());
        $this->assertSame('Total Pemasukan Laundry', $summary->getCell('A6')->getValue());
        $this->assertSame(90000.0, (float) $summary->getCell('B6')->getValue());
        $this->assertSame('Jumlah Transaksi', $summary->getCell('A7')->getValue());
        $this->assertSame(1, (int) $summary->getCell('B7')->getValue());
        $this->assertSame('Pemasukan per Metode Pembayaran', $summary->getCell('A10')->getValue());
        $this->assertSame(90000.0, (float) $summary->getCell('C12')->getValue());

        $expenseSummary = $book->getSheetByName('Ringkasan Pengeluaran');
        $this->assertSame('Listrik', $expenseSummary->getCell('A6')->getValue());
        $this->assertSame(25000.0, (float) $expenseSummary->getCell('B6')->getValue());
        $this->assertSame('Total Pengeluaran Operasional', $expenseSummary->getCell('A7')->getValue());
        $this->assertSame(25000.0, (float) $expenseSummary->getCell('B7')->getValue());

        $values = $this->exportCellValues($book);
        foreach (['Laba Rugi', 'Arus Kas', 'Anggaran', 'Saldo Awal', 'Saldo Akhir', 'Akun Kas', 'Transfer Kas'] as $forbidden) {
            $this->assertNotContains($forbidden, $values, "Export tidak boleh memuat {$forbidden}.");
        }
    }

    public function test_laba_rugi_dan_arus_kas_tidak_lagi_tersedia(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/v1/finance/laba-rugi')
            ->assertNotFound();

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/v1/finance/arus-kas')
            ->assertNotFound();
    }

    public function test_admin_can_export_finance_report(): void
    {
        // Per final RBAC spec: Admin can view and export finance via finance.view.
        $admin = $this->userWithRole('admin');
        $this->actingAs($admin, 'sanctum')
            ->get('/api/v1/finance/export?type=summary')
            ->assertOk();
    }

    public function test_karyawan_cannot_export_finance_report(): void
    {
        $karyawan = $this->userWithRole('karyawan');
        $this->actingAs($karyawan, 'sanctum')
            ->get('/api/v1/finance/export?type=summary')
            ->assertForbidden();
    }

    public function test_owner_can_record_payment_via_api(): void
    {
        // Per final RBAC spec: Owner can record payments (payments.create).
        $owner = $this->userWithRole('owner');
        $order = $this->orderWithLines([['harga' => 10000, 'jumlah' => 1]], ['status_pesanan' => 'menunggu']);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/v1/payments', [
                'id_pesanan' => $order->id_pesanan,
                'id_metode_pembayaran' => $this->master['cash']->id_metode_pembayaran,
                'jumlah_bayar' => 10000,
                'idempotency_key' => '11111111-1111-1111-1111-111111111111',
                'jenis_pembayaran' => 'pelunasan',
                'amount_received' => 10000,
            ])
            ->assertCreated();

        $this->assertSame(1, Pembayaran::count());
    }

    public function test_karyawan_can_record_payment_via_api(): void
    {
        $karyawan = $this->userWithRole('karyawan');
        $order = $this->orderWithLines([['harga' => 10000, 'jumlah' => 1]], ['status_pesanan' => 'menunggu']);

        $this->actingAs($karyawan, 'sanctum')
            ->postJson('/api/v1/payments', [
                'id_pesanan' => $order->id_pesanan,
                'id_metode_pembayaran' => $this->master['cash']->id_metode_pembayaran,
                'jumlah_bayar' => 10000,
                'idempotency_key' => '22222222-2222-2222-2222-222222222222',
                'jenis_pembayaran' => 'pelunasan',
                'amount_received' => 10000,
            ])
            ->assertCreated();

        $this->assertSame(1, Pembayaran::count());
    }

    public function test_cash_balance_uses_paid_expenses_only(): void
    {
        $order = $this->orderWithLines([['harga' => 100000, 'jumlah' => 1]], ['status_pesanan' => 'selesai']);
        $this->successfulPayment($order, 100000, $this->master['cash'], 100000);

        // Unpaid expense should not reduce cash.
        Pengeluaran::factory()->create([
            'jumlah' => 40000,
            'status_pengeluaran' => 'berlaku',
            'payment_status' => 'unpaid',
            'paid_amount' => 0,
        ]);
        // Paid expense should reduce cash.
        Pengeluaran::factory()->create([
            'jumlah' => 25000,
            'status_pengeluaran' => 'berlaku',
            'payment_status' => 'paid',
            'paid_amount' => 25000,
        ]);

        $balance = FinancialMetricsService::combinedCashBalance();
        $this->assertMoney(75000, $balance);
    }

    public function test_payment_method_recap_uses_net_cash_and_ignores_void_payments(): void
    {
        $owner = $this->userWithRole('owner');
        $order = $this->orderWithLines([['harga' => 100000, 'jumlah' => 1]]);
        $this->successfulPayment($order, 90000, $this->master['cash'], 100000); // 10k kembalian
        $void = $this->successfulPayment($order, 10000, $this->master['transfer'], 10000);
        $void->update(['void_at' => now()]);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/v1/finance/payment-method-recap?period=harian')
            ->assertOk()
            ->assertJsonPath('data.total', 90000)
            ->assertJsonPath('data.transactions', 1)
            ->assertJsonPath('data.methods.0.amount', 90000);
    }

    public function test_export_does_not_mutate_data(): void
    {
        $owner = $this->userWithRole('owner');
        $beforePayments = Pembayaran::count();
        $beforeExpenses = Pengeluaran::count();

        $this->actingAs($owner, 'sanctum')
            ->get('/api/v1/finance/export?type=summary')
            ->assertOk();

        $this->assertSame($beforePayments, Pembayaran::count());
        $this->assertSame($beforeExpenses, Pengeluaran::count());
    }

    /**
     * Regression: laporan keuangan lengkap sebelum pemisahan memuat 4 sheet:
     * Ringkasan Pemasukan, Pembayaran, Pengeluaran, Ringkasan Pengeluaran.
     * Setelah pemisahan file, sheet Pembayaran tetap ada di /payments/export
     * dan tidak boleh lagi di /finance/export. Sheet lain wajib tetap utuh.
     */
    public function test_finance_export_contains_all_financial_sheets_and_no_payment_sheet(): void
    {
        $owner = $this->userWithRole('owner');

        $response = $this->actingAs($owner, 'sanctum')
            ->get('/api/v1/finance/export?period=rentang&start_date=2026-12-01&end_date=2026-12-31')
            ->assertOk();

        $path = tempnam('/tmp/opencode', 'finance-export-').'.xlsx';
        file_put_contents($path, $response->streamedContent());
        $book = IOFactory::load($path);
        @unlink($path);

        // Original laporan lengkap = 4 sheet; yang dimisahkan hanya 'Pembayaran'.
        $this->assertSame(
            ['Ringkasan Pemasukan', 'Pengeluaran', 'Ringkasan Pengeluaran'],
            $book->getSheetNames(),
            'Finance export harus memuat seluruh sheet non-pembayaran laporan asli.');
        $this->assertNotContains('Pembayaran', $book->getSheetNames());
    }

    /**
     * Export khusus pembayaran harus hanya berisi sheet 'Pembayaran',
     * mengecualikan void, dan mematuhi filter.
     */
    public function test_payment_export_contains_only_payment_sheet_and_excludes_void(): void
    {
        $owner = $this->userWithRole('owner');
        $today = now()->toDateString();

        $order = $this->orderWithLines([['harga' => 100000, 'jumlah' => 1]], ['status_pesanan' => 'selesai']);
        $this->successfulPayment($order, 90000, $this->master['cash'], 100000); // 10k kembalian

        $void = $this->successfulPayment($order, 10000, $this->master['transfer'], 10000);
        $void->update(['void_at' => now(), 'kode_pembayaran' => 'PAY-VOID']);

        $response = $this->actingAs($owner, 'sanctum')
            ->get('/api/v1/payments/export?'.http_build_query([
                'period' => 'rentang',
                'tanggal_mulai' => $today,
                'tanggal_selesai' => $today,
                'id_metode_pembayaran' => $this->master['cash']->id_metode_pembayaran,
            ]))
            ->assertOk();

        $path = tempnam('/tmp/opencode', 'payments-export-').'.xlsx';
        file_put_contents($path, $response->streamedContent());
        $book = IOFactory::load($path);
        @unlink($path);

        $this->assertSame(['Pembayaran'], $book->getSheetNames());
        $paymentSheet = $book->getSheetByName('Pembayaran');
        $this->assertSame('Kode Pembayaran', (string) $paymentSheet->getCell('A5')->getValue());

        // Cari baris dengan kode PAY-CASH-xxx / PAY-VOID; hanya yang bukan void yang ada.
        $found = false;
        foreach ($paymentSheet->rangeToArray('A6:A50') as $row) {
            if (isset($row[0]) && $row[0] !== null && $row[0] !== '') {
                if ((string) $row[0] === 'PAY-VOID') {
                    $this->fail('Export pembayaran tidak boleh memuat data void.');
                }
                $found = true;
            }
        }
        $this->assertTrue($found, 'Export pembayaran harus memuat minimal satu baris data.');
    }

    public function test_payment_data_moved_to_payments_export_is_not_lost(): void
    {
        $owner = $this->userWithRole('owner');
        $today = now()->toDateString();

        $order = $this->orderWithLines([['harga' => 200000, 'jumlah' => 1]], ['status_pesanan' => 'selesai']);
        $this->successfulPayment($order, 150000, $this->master['cash'], 200000); // 50k kembalian
        $this->successfulPayment($order, 30000, $this->master['transfer'], 30000);

        $params = http_build_query([
            'period' => 'rentang',
            'tanggal_mulai' => $today,
            'tanggal_selesai' => $today,
        ]);

        // Data pembayaran harus ada di /payments/export (sheet tunggal).
        $paymentsPath = tempnam('/tmp/opencode', 'payments-split-').'.xlsx';
        $paymentsContent = $this->actingAs($owner, 'sanctum')
            ->get('/api/v1/payments/export?'.$params)
            ->assertOk()
            ->streamedContent();
        file_put_contents($paymentsPath, $paymentsContent);
        $paymentsBook = IOFactory::load($paymentsPath);
        @unlink($paymentsPath);
        $this->assertSame(['Pembayaran'], $paymentsBook->getSheetNames());

        $codes = [];
        foreach ($paymentsBook->getSheetByName('Pembayaran')->rangeToArray('A6:A50') as $row) {
            if (isset($row[0]) && $row[0] !== null && $row[0] !== '') {
                $codes[] = (string) $row[0];
            }
        }
        $this->assertCount(2, $codes, 'Dua pembayaran harus ada di file khusus pembayaran.');

        // Laporan keuangan tetap menyajikan total pemasukan yang sama dan TIDAK
        // memuat sheet/kolom data baris pembayaran (baris detail sudah pindah).
        $financePath = tempnam('/tmp/opencode', 'finance-split-').'.xlsx';
        $financeContent = $this->actingAs($owner, 'sanctum')
            ->get('/api/v1/finance/export?'.$params)
            ->assertOk()
            ->streamedContent();
        file_put_contents($financePath, $financeContent);
        $financeBook = IOFactory::load($financePath);
        @unlink($financePath);

        $summary = $financeBook->getSheetByName('Ringkasan Pemasukan');
        $this->assertMoney(180000, (float) $summary->getCell('B6')->getValue());
        $this->assertNotContains('Pembayaran', $financeBook->getSheetNames());
    }

    public function test_export_filenames_reflect_separate_reports(): void
    {
        $owner = $this->userWithRole('owner');
        $today = now()->toDateString();

        // Laporan keuangan -> nama file "laporan-keuangan-..." (bukan pengeluaran).
        $finance = $this->actingAs($owner, 'sanctum')
            ->get('/api/v1/finance/export?'.http_build_query([
                'period' => 'rentang',
                'tanggal_mulai' => $today,
                'tanggal_selesai' => $today,
            ]))
            ->assertOk();

        $financeDisposition = (string) $finance->headers->get('content-disposition');
        $this->assertStringContainsString('laporan-keuangan-', $financeDisposition);
        $this->assertStringEndsWith('.xlsx', $financeDisposition);

        // Export pembayaran -> nama file "pembayaran-..." dan satu sheet.
        $payments = $this->actingAs($owner, 'sanctum')
            ->get('/api/v1/payments/export?'.http_build_query([
                'period' => 'rentang',
                'tanggal_mulai' => $today,
                'tanggal_selesai' => $today,
            ]))
            ->assertOk();

        $paymentsDisposition = (string) $payments->headers->get('content-disposition');
        $this->assertStringContainsString('pembayaran-', $paymentsDisposition);
        $this->assertStringEndsWith('.xlsx', $paymentsDisposition);

        $paymentsPath = tempnam('/tmp/opencode', 'payments-filename-').'.xlsx';
        file_put_contents($paymentsPath, $payments->streamedContent());
        $paymentsBook = IOFactory::load($paymentsPath);
        @unlink($paymentsPath);
        $this->assertSame(['Pembayaran'], $paymentsBook->getSheetNames());

        // Laporan keuangan tidak memuat sheet Pembayaran.
        $financePath = tempnam('/tmp/opencode', 'finance-filename-').'.xlsx';
        file_put_contents($financePath, $finance->streamedContent());
        $financeBook = IOFactory::load($financePath);
        @unlink($financePath);
        $this->assertNotContains('Pembayaran', $financeBook->getSheetNames());
        $this->assertSame(
            ['Ringkasan Pemasukan', 'Pengeluaran', 'Ringkasan Pengeluaran'],
            $financeBook->getSheetNames(),
        );
    }

    public function test_routes_map_to_separated_controllers_without_duplicates(): void
    {
        $routes = collect(\Illuminate\Support\Facades\Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => in_array('GET', $r->methods(), true))
            ->filter(fn ($r) => str_contains($r->uri(), 'export'));

        $finance = $routes->first(fn ($r) => $r->uri() === 'api/v1/finance/export');
        $payments = $routes->first(fn ($r) => $r->uri() === 'api/v1/payments/export');

        $this->assertNotNull($finance);
        $this->assertNotNull($payments);
        $this->assertSame('App\\Http\\Controllers\\Api\\V1\\FinanceExportController@export', $finance->getActionName());
        $this->assertSame('App\\Http\\Controllers\\Api\\V1\\FinanceExportController@exportPayments', $payments->getActionName());

        // Tidak ada duplikat untuk endpoint yang sama.
        $this->assertSame(1, $routes->filter(fn ($r) => $r->uri() === 'api/v1/finance/export')->count());
        $this->assertSame(1, $routes->filter(fn ($r) => $r->uri() === 'api/v1/payments/export')->count());
    }

    public function test_finance_export_allows_admin_denies_karyawan(): void
    {
        // Per final RBAC spec: Admin can export (finance.view); Karyawan cannot.
        $admin = $this->userWithRole('admin');
        $karyawan = $this->userWithRole('karyawan');

        $this->actingAs($admin, 'sanctum')->get('/api/v1/payments/export?period=rentang')->assertOk();
        $this->actingAs($karyawan, 'sanctum')->get('/api/v1/payments/export?period=rentang')->assertForbidden();
    }

    /** @return list<string> */
    private function exportCellValues(\PhpOffice\PhpSpreadsheet\Spreadsheet $book): array
    {
        $values = [];

        foreach ($book->getAllSheets() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $cells = $row->getCellIterator();
                $cells->setIterateOnlyExistingCells(false);

                foreach ($cells as $cell) {
                    $value = $cell->getValue();

                    if (is_string($value) && $value !== '') {
                        $values[] = $value;
                    }
                }
            }
        }

        return $values;
    }
}
