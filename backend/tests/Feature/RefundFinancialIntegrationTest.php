<?php

namespace Tests\Feature;

use App\Models\CashLedgerEntry;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\Pesanan;
use App\Models\Refund;
use App\Services\Financial\CashLedgerService;
use App\Services\Financial\FinancialMetricsService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Carbon;
use Tests\CoreApiTestCase;

/**
 * Phase 3.7 — Refund Financial Integration & Final Metrics Correction.
 *
 * Regression tests:
 *  1. Refund diajukan tidak masuk refund liability.
 *  2. Refund disetujui menambah refund liability.
 *  3. Refund dibayar mengurangi liability.
 *  4. Refund dibayar mengurangi net revenue.
 *  5. Refund dibayar mengurangi combined cash balance.
 *  6. Refund void tidak dihitung.
 *  7. Refund idempotency tidak membuat double posting.
 *  8. Customer Advances untuk pesanan batal.
 *  9. Customer Advances setelah refund.
 * 10. Tidak ada double-counting expense dan refund.
 */
final class RefundFinancialIntegrationTest extends CoreApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->setClock('2026-11-29 08:00:00');
        $this->seedMasterData();
        $this->seed(RolePermissionSeeder::class);
    }

    private function owner()
    {
        return $this->userWithRole('owner');
    }

    /** Buat pesanan selesai dengan pembayaran sukses. */
    private function completedOrderWithPayment(int $total = 100000, int $applied = 100000): array
    {
        $order = $this->orderWithLines([['harga' => $total, 'jumlah' => 1]]);
        $method = \App\Models\MetodePembayaran::query()->where('kode', 'tunai')->firstOrFail();
        $payment = $this->successfulPayment($order, $applied, $method, $applied);
        $order->update(['status_pesanan' => 'selesai']);

        return [$order, $payment];
    }

    /** Buat refund dengan status tertentu. */
    private function makeRefund(
        Pesanan $order,
        Pembayaran $payment,
        string $status,
        int $nominal = 30000,
        ?Carbon $paidAt = null,
        ?Carbon $voidAt = null,
        ?int $ownerId = null,
    ): Refund {
        return Refund::create([
            'kode_refund' => 'RFD-INT-'.rand(1000, 9999),
            'id_pesanan' => $order->id_pesanan,
            'id_pembayaran' => $payment->id_pembayaran,
            'jenis_refund' => 'pembayaran',
            'nominal' => $nominal,
            'metode' => 'tunai',
            'status' => $status,
            'alasan' => 'Test integrasi finansial',
            'requested_by' => $ownerId ?? $this->owner()->id,
            'approved_by' => in_array($status, ['disetujui', 'dibayarkan', 'void'], true) ? ($ownerId ?? $this->owner()->id) : null,
            'approved_at' => in_array($status, ['disetujui', 'dibayarkan', 'void'], true) ? now() : null,
            'paid_by' => $status === 'dibayarkan' ? ($ownerId ?? $this->owner()->id) : null,
            'paid_at' => $status === 'dibayarkan' ? ($paidAt ?? now()) : null,
            'void_at' => $voidAt,
        ]);
    }

    // TEST 1: Refund diajukan tidak masuk refund liability
    public function test_refund_diajukan_tidak_masuk_refund_liability(): void
    {
        [$order, $payment] = $this->completedOrderWithPayment();
        $this->makeRefund($order, $payment, 'diajukan', 30000);

        $this->assertMoney(0, FinancialMetricsService::refundLiability());
    }

    // TEST 2: Refund disetujui menambah refund liability
    public function test_refund_disetujui_menambah_refund_liability(): void
    {
        [$order, $payment] = $this->completedOrderWithPayment();
        $this->makeRefund($order, $payment, 'disetujui', 30000);

        $this->assertMoney(30000, FinancialMetricsService::refundLiability());
    }

    // TEST 3: Refund dibayar mengurangi liability
    public function test_refund_dibayar_mengurangi_liability(): void
    {
        [$order, $payment] = $this->completedOrderWithPayment();

        $this->makeRefund($order, $payment, 'disetujui', 30000);
        $this->assertMoney(30000, FinancialMetricsService::refundLiability());

        // Bayar refund -> liability harus nol, paidRefunds = 30k.
        Refund::query()->where('status', 'disetujui')->update([
            'status' => 'dibayarkan',
            'paid_at' => now(),
            'paid_by' => $this->owner()->id,
        ]);

        $this->assertMoney(0, FinancialMetricsService::refundLiability());
        $this->assertMoney(30000, FinancialMetricsService::paidRefunds());
    }

    // TEST 4: Refund dibayar mengurangi net revenue
    public function test_refund_dibayar_mengurangi_net_revenue(): void
    {
        [$order, $payment] = $this->completedOrderWithPayment(100000, 100000);

        $revenueBefore = FinancialMetricsService::netServiceRevenue();
        $this->assertMoney(100000, $revenueBefore);

        $this->makeRefund($order, $payment, 'dibayarkan', 30000);

        $revenueAfter = FinancialMetricsService::netServiceRevenue();
        $this->assertMoney(70000, $revenueAfter);
    }

    // TEST 5: Refund dibayar mengurangi combined cash balance
    public function test_refund_dibayar_mengurangi_combined_cash_balance(): void
    {
        [$order, $payment] = $this->completedOrderWithPayment(100000, 100000);

        // Pastikan ledger payment sudah terposting.
        CashLedgerService::recordPaymentCashIn($payment);

        // Saldo awal gabungan dikonfigurasi lewat akun kas (single opening balance).
        $account = \App\Models\CashAccount::create([
            'kode_akun' => 'KAS-UTAMA',
            'nama_akun' => 'Kas Utama',
            'tipe_akun' => 'tunai',
            'is_default' => true,
            'is_active' => true,
        ]);
        \App\Models\CashAccountOpeningBalance::create([
            'cash_account_id' => $account->id_cash_account,
            'amount' => 50000,
            'effective_date' => now()->toDateString(),
            'status' => 'active',
            'created_by' => $this->owner()->id,
            'recorded_at' => now(),
        ]);

        $before = FinancialMetricsService::combinedCashBalance();
        // before = 50k opening + 100k netCashIn = 150k
        $this->assertMoney(150000, $before);

        $this->makeRefund($order, $payment, 'dibayarkan', 30000);

        $after = FinancialMetricsService::combinedCashBalance();
        $this->assertMoney($before - 30000, $after);
        $this->assertMoney(120000, $after);
    }

    // TEST 6: Refund void tidak dihitung
    public function test_refund_void_tidak_dihitung(): void
    {
        [$order, $payment] = $this->completedOrderWithPayment();
        $this->makeRefund($order, $payment, 'disetujui', 30000, null, now());

        $this->assertMoney(0, FinancialMetricsService::refundLiability());
        $this->assertMoney(0, FinancialMetricsService::paidRefunds());

        // Net revenue tidak berubah karena refund void.
        $this->assertMoney(100000, FinancialMetricsService::netServiceRevenue());
    }

    // TEST 7: Refund idempotency tidak membuat double posting
    public function test_refund_idempotency_tidak_membuat_double_posting(): void
    {
        [$order, $payment] = $this->completedOrderWithPayment();
        $refund = $this->makeRefund($order, $payment, 'dibayarkan', 30000);

        CashLedgerService::recordRefundPaid($refund);
        CashLedgerService::recordRefundPaid($refund); // ulang

        $this->assertSame(1, CashLedgerEntry::query()
            ->where('source_type', 'refund')
            ->where('source_id', $refund->id_refund)
            ->count());
    }

    // TEST 8: Customer Advances untuk pesanan batal
    public function test_customer_advances_untuk_pesanan_batal(): void
    {
        $order = $this->orderWithLines([['harga' => 100000, 'jumlah' => 1]]);
        $method = \App\Models\MetodePembayaran::query()->where('kode', 'transfer_bank')->firstOrFail();
        $this->successfulPayment($order, 50000, $method);
        $order->update(['status_pesanan' => 'dibatalkan']);

        // Uang muka dari pesanan batal tetap menjadi kewajiban.
        $this->assertMoney(50000, FinancialMetricsService::customerAdvances());
    }

    // TEST 9: Customer Advances setelah refund
    public function test_customer_advances_setelah_refund(): void
    {
        $order = $this->orderWithLines([['harga' => 100000, 'jumlah' => 1]]);
        $method = \App\Models\MetodePembayaran::query()->where('kode', 'transfer_bank')->firstOrFail();
        $payment = $this->successfulPayment($order, 50000, $method);
        $order->update(['status_pesanan' => 'dibatalkan']);

        // Sebelum refund: advances 50k.
        $this->assertMoney(50000, FinancialMetricsService::customerAdvances());

        // Bayar refund 20k -> advances jadi 30k.
        $this->makeRefund($order, $payment, 'dibayarkan', 20000);
        $this->assertMoney(30000, FinancialMetricsService::customerAdvances());
    }

    // TEST 10: Tidak ada double-counting expense dan refund
    public function test_tidak_ada_double_counting_expense_dan_refund(): void
    {
        [$order, $payment] = $this->completedOrderWithPayment(100000, 100000);

        // Buat expense operasional 10k (bukan refund).
        Pengeluaran::factory()->create([
            'jumlah' => 10000,
            'tanggal' => now()->toDateString(),
            'status_pengeluaran' => 'berlaku',
            'biaya_benar_dikeluarkan' => true,
        ]);

        // Bayar refund 30k.
        $this->makeRefund($order, $payment, 'dibayarkan', 30000);

        $revenue = FinancialMetricsService::netServiceRevenue(); // 100k - 30k = 70k
        $expenses = FinancialMetricsService::totalExpenses(); // 10k
        $profit = FinancialMetricsService::netProfit();

        // Net profit harus = revenue - expenses = 70k - 10k = 60k.
        // Refund TIDAK dihitung dua kali (sekali di revenue, bukan di expenses).
        $this->assertMoney(70000, $revenue);
        $this->assertMoney(10000, $expenses);
        $this->assertMoney(60000, $profit);
    }

    // TEST 11: H3 - Refund pada pesanan dibatalkan tidak mengurangi net revenue
    public function test_h3_refund_pesanan_dibatalkan_tidak_mengurangi_net_revenue(): void
    {
        $order = $this->orderWithLines([['harga' => 100000, 'jumlah' => 1]]);
        $method = \App\Models\MetodePembayaran::query()->where('kode', 'transfer_bank')->firstOrFail();
        $payment = $this->successfulPayment($order, 100000, $method);
        
        $order->update(['status_pesanan' => 'dibatalkan']);
        $this->makeRefund($order, $payment, 'dibayarkan', 30000);

        // Revenue harus 0 karena order dibatalkan (bukan selesai).
        // Refund 30k dibayar tidak mengurangi revenue (net revenue 0).
        $this->assertMoney(0, FinancialMetricsService::netServiceRevenue());
        $this->assertMoney(0, FinancialMetricsService::paidRefundsOnCompletedOrders());
    }
}
