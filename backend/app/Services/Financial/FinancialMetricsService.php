<?php

namespace App\Services\Financial;

use App\Models\FinanceOpeningBalance;
// use App\Models\MetodePembayaran;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Pengeluaran;
use App\Models\Refund;
use App\Services\Employee\EmployeePayments;
use App\Services\Payments\PaymentMethodNormalizer;
use App\Services\Payments\PaymentQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;

/**
 * SINGLE SOURCE OF TRUTH untuk perhitungan keuangan Laundry Management System.
 *
 * Semua formula di bawah mengikuti Kontrak Akuntansi Owner yang disepakadi
 * di Phase 3.5 dan diterima dalam Phase 3.4. Tidak ada logika bisnis yang
 * tersebar ke banyak controller — semua metrik diambil dari sini.
 *
 * Prinsip utama:
 * - Revenue diakrual: berdasarkan status pesanan "selesai", BUKAN jumlah_bayar mentah.
 * - DP/Angsuran sebelum selesai = Customer Advances (liabilitas), BUKAN pendapatan.
 * - Pembayaran setelah selesai mengurangi piutang, BUKAN menambah revenue.
 * - Cash In = amount_received - change_amount (kas actual), BUKAMOUNT_applied.
 * - Pengeluaran dibatalkan = status "dibatalkan", BUKA force delete.
 * - Refund dibayar mengurangi Net Service Revenue (BUKAN expense), mencegah double-counting.
 * - Refund approved tapi unpaid = liability, TIDAK mengurangi kas; refund paid = mengurangi kas tepat sekali.
 */
final class FinancialMetricsService
{
    /** Status pesanan yang masih aktif (belum selesai/dibatalkan). */
    public const ACTIVE_ORDER_STATUSES = ['menunggu', 'diproses', 'finishing', 'siap_diambil'];

    /** Status pesanan yang dianggap "selesai" untuk pengakuan pendapatan. */
    public const COMPLETED_ORDER_STATUSES = ['selesai'];

    /** Status pengeluaran yang dianggap "aktif" untuk laporan laba rugi. */
    public const ACTIVE_EXPENSE_STATUSES = ['berlaku'];

    /**
     * --- REVENUE RECOGNITION ---
     *
     * Semua rumus di bawah bersifat Akrual (accrual basis):
     * - Pendapatan diakui saat pesanan berstatus "selesai".
     * - DP/Angsuran sebelum selesai adalah Customer Advances (liabilitas), bukan revenue.
     * - Pembayaran setelah selesai hanya mengurangi piutang.
     */

    /**
     * Total nilai kontrak bruto dari pesanan selesai (SUM of subtotal).
     * Digunakan untuk cross-check dan laporan kas.
     */
    public static function grossServiceValue(int $companyId = null, ?Carbon $from = null, ?Carbon $to = null): float
    {
        $query = Pesanan::when(
            $companyId,
            fn ($q) => $q->where('id_user', $companyId),
            fn ($q) => $q
        )
            ->whereIn('status_pesanan', self::COMPLETED_ORDER_STATUSES);

        $query = self::scopeCompletedByPeriod($query, $from, $to);

        return (float) $query->sum('subtotal');
    }

    private static function scopeCompletedByPeriod(Builder|QueryBuilder $query, ?Carbon $from, ?Carbon $to): Builder|QueryBuilder
    {
        if ($from === null && $to === null) {
            return $query;
        }

        $from ??= Carbon::parse('1970-01-01');
        $to ??= Carbon::parse('2999-12-31');

        // Pengakuan akrual dianggap pada tanggal selesai (tanggal_selesai).
        // Bila tanggal_selesai belum terisi, jatuh ke tanggal_masuk supaya data
        // historis tetap terekam dan tidak hilang dari laporan periode.
        $query->where(function ($q) use ($from, $to) {
            $q->where(function ($qq) use ($from, $to) {
                $qq->whereNotNull('tanggal_selesai')
                    ->whereBetween('tanggal_selesai', [$from, $to]);
            })->orWhere(function ($qq) use ($from, $to) {
                $qq->whereNull('tanggal_selesai')
                    ->whereBetween('tanggal_masuk', [$from, $to]);
            });
        });

        return $query;
    }

    /**
     * Total diskon yang diterapkan pada pesanan selesai (SUM of diskon).
     * Kurangi dari Gross Service Value untuk mendapatkan Net Service Revenue.
     */
    public static function totalDiscount(int $companyId = null, ?Carbon $from = null, ?Carbon $to = null): float
    {
        $query = Pesanan::when(
            $companyId,
            fn ($q) => $q->where('id_user', $companyId),
            fn ($q) => $q
        )
            ->whereIn('status_pesanan', self::COMPLETED_ORDER_STATUSES);

        $query = self::scopeCompletedByPeriod($query, $from, $to);

        return (float) $query->sum('diskon');
    }

    /**
     * Net Service Revenue (Pendapatan Bersih Jasa).
     * Rumus: SUM(total_harga) WHERE status_pesanan = 'selesai' MINUS paid refunds.
     * total_harga sudah termasuk diskon (total_harga = subtotal - diskon).
     * Jangan kurangi diskon dua kali.
     *
     * Paid refund HANYA mengurangi pendapatan bila pesanan terkait berstatus
     * "selesai". Refund untuk pesanan "dibatalkan" sudah dihapus dari basis
     * advances (lihat customerAdvances()) sehingga MENGALIKKAN peluang
     * pengurang double-pemulihan pendapatan: pesanan dibatalkan tidak pernah
     * diakui sebagai pendapatan.
     *
     * Ref: audit H3 — refund dibayar pada pesanan dibatalkan tidak boleh
     * menurunkan Net Service Revenue (nilainya hanya melepas advances).
     */
    public static function netServiceRevenue(int $companyId = null, ?Carbon $from = null, ?Carbon $to = null): float
    {
        $revenue = (float) Pesanan::when(
            $companyId,
            fn ($q) => $q->where('id_user', $companyId),
            fn ($q) => $q
        )
            ->whereIn('status_pesanan', self::COMPLETED_ORDER_STATUSES)
            ->when(
                $from || $to,
                fn ($q) => self::scopeCompletedByPeriod($q, $from, $to)
            )
            ->sum('total_harga');

        return round($revenue - self::paidRefundsOnCompletedOrders($companyId, $from, $to), 2);
    }

    /**
     * Refund dibayar yang miliki pesanan berstatus "selesai".
     * Hanya refund ini yang mengurangi pendapatan akrual.
     */
    public static function paidRefundsOnCompletedOrders(int $companyId = null, ?Carbon $from = null, ?Carbon $to = null): float
    {
        $query = Refund::query()
            ->where('status', 'dibayarkan')
            ->whereNotNull('paid_at')
            ->whereNull('void_at')
            ->whereHas('pesanan', fn ($q) => $q->whereIn('status_pesanan', self::COMPLETED_ORDER_STATUSES))
            ->when($from, fn ($q) => $q->where('paid_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('paid_at', '<=', $to->copy()->endOfDay()));

        if ($companyId !== null) {
            $query->whereHas('pesanan', fn ($q) => $q->where('id_user', $companyId));
        }

        return (float) $query->sum('nominal');
    }

    /**
     * Total Gross Service Value dikurangi total discount.
     * Sama persis dengan netServiceRevenue, tetapi dinyatakan secara eksplisit
     * untuk keperluan dokumentasi dan cross-check.
     */
    public function calculateNetServiceRevenue(?Carbon $from = null, ?Carbon $to = null): float
    {
        return self::netServiceRevenue(null, $from, $to);
    }

    /**
     * --- CUSTOMER ADVANCES (Uang Muka Pelanggan) ---
     *
     * Definisi: Saldo pembayaran valid yang diterima untuk pesanan yang
     * BELUM berstatus "selesai". Advances adalah kewajiban sistem terhadap
     * pelanggan (jasa belum diberikan atau uang belum dikembalikan).
     *
     * Formula:
     *   SUM(amount_applied) WHERE
     *     - status_pembayaran = 'berhasil'
     *     - void_at IS NULL
     *     - pesanan.status_pesanan NOT IN ('selesai', 'dibatalkan')
     *   +
     *   SUM(amount_applied) WHERE
     *     - status_pembayaran = 'berhasil'
     *     - void_at IS NULL
     *     - pesanan.status_pesanan = 'dibatalkan'
     *   -
     *   SUM(nominal refund) WHERE
     *     - status = 'dibayarkan'
     *     - paid_at IS NOT NULL
     *     - pesanan terkait berstatus 'dibatalkan'
     *
     * Catatan: Uang muka dari pesanan batal tetap menjadi kewajiban selama
     * belum dikembalikan (refund). Refund yang sudah dibayar mengurangi
     * kewajiban terkait. Pesanan selesai tidak lagi masuk Customer Advances.
     */
    public static function customerAdvances(int $companyId = null): float
    {
        $query = EmployeePayments::successful();

        $query->whereNotNull('pembayaran.id_pesanan')
            ->whereIn('pembayaran.id_pesanan', function ($sub) use ($companyId) {
                $sub->select('id_pesanan')->from('pesanan')
                    ->whereNotIn('status_pesanan', ['selesai']);

                if ($companyId !== null) {
                    $sub->where('id_user', $companyId);
                }
            });

        $result = (float) $query->sum('pembayaran.amount_applied');

        // Kurangi advances untuk pesanan batal dengan refund yang sudah dibayarkan.
        $refundQuery = Refund::query()
            ->where('status', 'dibayarkan')
            ->whereNotNull('paid_at')
            ->whereNull('void_at')
            ->whereHas('pesanan', function ($q) {
                $q->where('status_pesanan', 'dibatalkan');
            });

        if ($companyId !== null) {
            $refundQuery->whereHas('pesanan', function ($q) use ($companyId) {
                $q->where('id_user', $companyId);
            });
        }

        $refundedForCancelledOrders = (float) $refundQuery->sum('nominal');

        return max(0.0, $result - $refundedForCancelledOrders);
    }

    /**
     * Advances untuk satu pesanan tertentu.
     * Nilai ini akan menuju nol ketika pesanan mencapai status "selesai"
     * (karena logika transisi akan memindahkan advances -> receivables).
     * Untuk pesanan batal, nilai berkurang seiring refund yang sudah dibayarkan.
     */
    public static function customerAdvancesForOrder(Pesanan $order): float
    {
        $applied = (float) EmployeePayments::successful()
            ->where('id_pesanan', $order->id_pesanan)
            ->sum('amount_applied');

        if ($order->status_pesanan === 'selesai') {
            return 0.0;
        }

        $refunded = (float) Refund::query()
            ->where('id_pesanan', $order->id_pesanan)
            ->where('status', 'dibayarkan')
            ->whereNotNull('paid_at')
            ->whereNull('void_at')
            ->sum('nominal');

        return max(0.0, $applied - $refunded);
    }

    /**
     * Apakah ada advances aktif untuk pesanan ini.
     */
    public static function hasActiveAdvances(Pesanan $order): bool
    {
        return self::customerAdvancesForOrder($order) > 0;
    }

    /**
     * --- RECEIVABLES (Piutang Usaha) ---
     *
     * Definisi: Sisa nilai kontrak dari pesanan yang sudah "selesai"
     * dikurangi pembayaran valid yang sudah dialokasikan.
     *
     * Formula per pesanan: MAX(0, total_harga - SUM(amount_applied))
     *   - Filternya: status_pembayaran = 'berhasil' AND void_at IS NULL
     *   - Pesanan tanpa pembayaran pun tetap menghasilkan piutang penuh.
     *   - Piutang minimal nol (tidak boleh negatif).
     *
     * Total Receivables = SUM over semua pesanan selesai di atas.
     */
    public static function receivables(int $companyId = null): float
    {
        $query = Pesanan::when(
            $companyId,
            fn ($q) => $q->where('id_user', $companyId),
            fn ($q) => $q
        )
            ->whereIn('status_pesanan', self::COMPLETED_ORDER_STATUSES);

        $pesanans = $query->get();

        $totalReceivables = 0.0;

        foreach ($pesanans as $pesanan) {
            $applied = (float) EmployeePayments::successful()
                ->where('id_pesanan', $pesanan->id_pesanan)
                ->sum('amount_applied');

            $sisa = max(0, (float) $pesanan->total_harga - $applied);
            $totalReceivables += $sisa;
        }

        return $totalReceivables;
    }

    /**
     * Receivables per pesanan single.
     */
    public static function receivablesForOrder(Pesanan $order): float
    {
        $applied = (float) EmployeePayments::successful()
            ->where('id_pesanan', $order->id_pesanan)
            ->sum('amount_applied');

        return max(0, (float) $order->total_harga - $applied);
    }

    /**
     * --- CASH FLOW ---
     *
     * Cash In dan Cash Out berdasarkan pergerakan uang aktual,
     * BUKAN sekadar mengandalkan amount_applied.
     */

    /**
     * Net Cash In dari pembayaran pelanggan.
     * Formula: SUM(amount_received - change_amount) WHERE status_pembayaran = 'berhasil'.
     * Ini berbeda dengan amount_applied karena:
     * - Tunai: amount_received bisa melebihi outstanding, change dikembalikan.
     * - Non-tunai: change_amount = 0, amount_received <= outstanding.
     */
    public static function netCashIn(int $companyId = null, ?Carbon $from = null, ?Carbon $to = null): float
    {
        $query = EmployeePayments::successful()
            ->whereNotNull('id_pesanan')
            ->when($from, fn ($q) => $q->where('tanggal_pembayaran', '>=', $from))
            ->when($to, fn ($q) => $q->where('tanggal_pembayaran', '<=', $to->copy()->endOfDay()));

        if ($companyId !== null) {
            $query->whereHas('pesanan', fn ($q) => $q->where('id_user', $companyId));
        }

        $result = $query->sum(Pembayaran::raw('amount_received - change_amount'));

        return round((float) $result, 2);
    }

    /**
     * Gross Cash Received (total uang masuk sebelum kembalian).
     */
    public static function grossCashReceived(int $companyId = null, ?Carbon $from = null, ?Carbon $to = null): float
    {
        $query = EmployeePayments::successful()
            ->whereNotNull('id_pesanan')
            ->when($from, fn ($q) => $q->where('tanggal_pembayaran', '>=', $from))
            ->when($to, fn ($q) => $q->where('tanggal_pembayaran', '<=', $to->copy()->endOfDay()));

        if ($companyId !== null) {
            $query->whereHas('pesanan', fn ($q) => $q->where('id_user', $companyId));
        }

        return round((float) $query->sum('amount_received'), 2);
    }

    /**
     * Total kembalian yang dikembalikan pelanggan.
     * Hanya metode tunai yang punya change_amount > 0.
     */
    public static function totalChangeReturned(int $companyId = null, ?Carbon $from = null, ?Carbon $to = null): float
    {
        $query = EmployeePayments::successful()
            ->whereNotNull('id_pesanan')
            ->when($from, fn ($q) => $q->where('tanggal_pembayaran', '>=', $from))
            ->when($to, fn ($q) => $q->where('tanggal_pembayaran', '<=', $to->copy()->endOfDay()));

        if ($companyId !== null) {
            $query->whereHas('pesanan', fn ($q) => $q->where('id_user', $companyId));
        }

        return round((float) $query->sum('change_amount'), 2);
    }

    /**
     * Total Kas Masuk Bersih = Gross Cash Received - Total Change Returned.
     * Sama persis dengan netCashIn().
     */
    public function calculateNetCashFlow(?Carbon $from = null, ?Carbon $to = null): float
    {
        return self::grossCashReceived(null, $from, $to) - self::totalChangeReturned(null, $from, $to);
    }

    /**
     * --- EXPENSE ACCOUNTING ---
     *
     * Pengeluaran yang diakui dalam P&L berdasarkan status dan soft delete.
     */

    /**
     * Total beban (expenses) yang aktif untuk laporan laba rugi.
     * Hanya pengeluaran dengan status 'berlaku' AND deleted_at IS NULL.
     * Pengeluaran 'dibatalkan' tidak termasuk.
     */
    public static function totalExpenses(int $companyId = null, ?Carbon $from = null, ?Carbon $to = null): float
    {
        $query = Pengeluaran::whereIn('status_pengeluaran', self::ACTIVE_EXPENSE_STATUSES)
            ->whereNull('deleted_at');

        $query->when($from, fn ($q) => $q->whereDate('tanggal', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('tanggal', '<=', $to->toDateString()));

        $query->when(
            $companyId,
            fn ($q) => $q->where('id_user', $companyId),
            fn ($q) => $q
        );

        return round((float) $query->sum('jumlah'), 2);
    }

    /**
     * Total beban aktif untuk satu kategori pada periode tertentu.
     *
     * Helper rekap pengeluaran per kategori. Filter status dan soft-delete
     * sama persis dengan totalExpenses(), sehingga angkanya konsisten dan
     * tidak memakai query pengeluaran terpisah.
     */
    public static function totalExpensesForCategory(
        string $category,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): float {
        $query = Pengeluaran::whereIn('status_pengeluaran', self::ACTIVE_EXPENSE_STATUSES)
            ->whereNull('deleted_at')
            ->where('kategori', $category)
            ->when($from, fn ($q) => $q->whereDate('tanggal', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('tanggal', '<=', $to->toDateString()));

        return round((float) $query->sum('jumlah'), 2);
    }

    /**
     * Total beban pengeluaran yang sudah dibatalkan (khusus untuk riwayat/audit).
     * Record tetap ada di DB dengan status 'dibatalkan', tidak menghapus.
     */
    public static function totalCancelledExpenses(int $companyId = null, ?Carbon $from = null, ?Carbon $to = null): float
    {
        $query = Pengeluaran::where('status_pengeluaran', 'dibatalkan');

        $query->when($from, fn ($q) => $q->whereDate('tanggal', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('tanggal', '<=', $to->toDateString()));

        $query->when(
            $companyId,
            fn ($q) => $q->where('id_user', $companyId),
            fn ($q) => $q
        );

        return round((float) $query->sum('jumlah'), 2);
    }

    /**
     * Net Profit = Net Service Revenue - Total Expenses - Paid Refunds.
     * Belum mencakup refund liability yang belum dibayar.
     */
    public static function netProfit(int $companyId = null, ?Carbon $from = null, ?Carbon $to = null): float
    {
        return round(
            self::netServiceRevenue($companyId, $from, $to) - self::totalExpenses($companyId, $from, $to),
            2
        );
    }

    /**
     * --- CASH ACCOUNTS & LEDGER INTEGRATION ---
     *
     * Semua mutasi kas harus menghasilkan ledger entry yang konsisten.
     * BUKAN hanya menyimpan amount_applied sebagai "kas".
     */

    /**
     * Saldo Kas Gabungan.
     * Formula: Opening Balance + Net Cash In - Net Cash Out.
     *
     * Net Cash In: dari self::netCashIn()
     * Net Cash Out: SUM(paid_amount) from pengeluaran + paid refunds.
     * Opening Balance: satu saldo awal gabungan (historical ledger balance).
     */
    public static function combinedCashBalance(int $companyId = null, ?Carbon $from = null, ?Carbon $to = null): float
    {
        // 1. Kas Masuk (Actual)
        $cashIn = self::netCashIn($companyId, $from, $to);

        // 2. Kas Keluar (Actual: only what is paid)
        // SUM of paid_amount from Pengeluaran (unpaid expenses do not reduce cash)
        $cashOutExpenses = (float) Pengeluaran::when(
            $companyId,
            fn ($q) => $q->where('id_user', $companyId)
        )
            ->whereIn('status_pengeluaran', self::ACTIVE_EXPENSE_STATUSES)
            ->when($from, fn ($q) => $q->whereDate('tanggal', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('tanggal', '<=', $to->toDateString()))
            ->sum('paid_amount');

        // SUM of paid refunds (historically, regardless of order status)
        $cashOutRefunds = self::paidRefunds($companyId, $from, $to);

        // 3. Opening Balance (Satu saldo awal gabungan)
        $opening = self::openingBalanceTotal($companyId);

        return round($opening + $cashIn - $cashOutExpenses - $cashOutRefunds, 2);
    }

    /**
     * Saldo awal gabungan yang dipakai seluruh laporan.
     *
     * Sumber utama: satu record aktif di `finance_opening_balances`.
     * Fallback: agregat record lama per akun (kompatibilitas data historis).
     * Tidak ada perhitungan saldo terpisah di controller.
     */
    public static function openingBalanceTotal(int $companyId = null): float
    {
        $combined = FinanceOpeningBalance::query()
            ->where('status', 'active')
            ->orderByDesc('effective_date')
            ->orderByDesc('id_opening_balance')
            ->first();

        if ($combined !== null) {
            return round((float) $combined->amount, 2);
        }

        $legacyTotal = (float) \App\Models\CashAccountOpeningBalance::query()
            ->where('status', 'active')
            ->whereHas('cashAccount', fn($q) => $q->where('is_active', true))
            ->sum('amount');

        return round($legacyTotal, 2);
    }

    /**
     * --- REFUND LIABILITY ---
     *
     * Refund berstatus disetujui tetapi belum dibayar merupakan kewajiban.
     * Refund berstatus diajukan belum menjadi kewajiban yang disetujui.
     * Refund ditolak atau void tidak masuk kewajiban.
     * Refund dibayarkan tidak lagi menjadi kewajiban (sudah mengurangi
     * net profit dan kas).
     *
     * Formula: SUM(nominal refund) WHERE
     *   - status = 'disetujui'
     *   - paid_at IS NULL
     *   - Jika id_pesanan disertakan: hanya pesanan dengan status tertentu.
     *
     * Hindari double-counting: liability ini hanya menghitung refund
     * yang masih menjadi beban sistem, bukan refund yang sudah dibayar.
     */
    public static function refundLiability(int $companyId = null): float
    {
        $query = Refund::query()
            ->where('status', 'disetujui')
            ->whereNull('paid_at')
            ->whereNull('void_at');

        if ($companyId !== null) {
            $query->whereHas('pesanan', function ($q) use ($companyId) {
                $q->where('id_user', $companyId);
            });
        }

        return (float) $query->sum('nominal');
    }

    /**
     * --- PAID REFUNDS ---
     *
     * Hanya refund yang benar-benar dibayar.
     * Gunakan paid_at dan status yang valid.
     * Jangan menghitung refund pending, diajukan, ditolak, atau void.
     * Pastikan pembayaran refund hanya dihitung sekali.
     *
     * Formula: SUM(nominal refund) WHERE
     *   - status = 'dibayarkan'
     *   - paid_at IS NOT NULL
     *   - void_at IS NULL (refund belum void)
     */
    public static function paidRefunds(int $companyId = null, ?Carbon $from = null, ?Carbon $to = null): float
    {
        $query = Refund::query()
            ->where('status', 'dibayarkan')
            ->whereNotNull('paid_at')
            ->whereNull('void_at')
            ->when($from, fn ($q) => $q->where('paid_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('paid_at', '<=', $to->copy()->endOfDay()));

        if ($companyId !== null) {
            $query->whereHas('pesanan', function ($q) use ($companyId) {
                $q->where('id_user', $companyId);
            });
        }

        return round((float) $query->sum('nominal'), 2);
    }

    /**
     * --- REKAP METODE PEMBAYARAN ---
     *
     * Rekap per metode pembayaran berdasarkan kas aktual yang benar-benar
     * diterima: `amount_received - change_amount`.
     *
     * Hanya pembayaran sah yang dihitung (status 'berhasil', bukan void,
     * bukan terhapus) dan pesanan terkait ada. Sumber tunggal ini menjamin
     * jumlah total rekap sama dengan `netCashIn()` pada periode yang sama,
     * sehingga tidak terjadi double count.
     *
     * Catatan keterbatasan skema `pembayaran`: tidak ada field status
     * settlement/verifikasi per-metode (QRIS/e-wallet). Semua pembayaran
     * berstatus 'berhasil' diperlakukan sebagai dana yang diterima; metode
     * bersifat klasifikasi, bukan akun kas terpisah.
     *
     * @return array{
     *   from: ?string, to: ?string, total: float, transactions: int,
     *   methods: list<array{id: string, nama_metode: string, kode: string, amount: float, transactions: int, gross_amount: float, change_amount: float}>
     * }
     */
    public static function paymentMethodBreakdown(?Carbon $from = null, ?Carbon $to = null, ?int $companyId = null, ?Builder $query = null): array
    {
        // A supplied query is used by the export so its totals and detail rows
        // obey the exact same filters. Normal dashboard callers use valid().
        // Historical rows are read only; no normalization writes are performed.
        $payments = ($query ? clone $query : PaymentQuery::valid())
            ->with('metodePembayaran:id_metode_pembayaran,kode,nama_metode')
            ->when($from, fn ($q) => $q->where('tanggal_pembayaran', '>=', $from))
            ->when($to, fn ($q) => $q->where('tanggal_pembayaran', '<=', $to->copy()->endOfDay()))
            ->when($companyId !== null, fn ($q) => $q->whereHas('pesanan', fn ($qq) => $qq->where('id_user', $companyId)))
            ->get(['id_pembayaran', 'id_metode_pembayaran', 'kode_metode', 'amount_received', 'change_amount']);

        $methods = $payments
            ->groupBy(function (Pembayaran $payment) {
                $method = PaymentMethodNormalizer::normalize(
                    $payment->metodePembayaran?->kode ?? $payment->kode_metode,
                    $payment->metodePembayaran?->nama_metode,
                );

                return $method['code'];
            })
            ->map(function ($group, $code) {
                // Collection keys that look numeric become int; force string.
                $code = (string) $code;

                /** @var Pembayaran $first */
                $first = $group->first();
                $method = PaymentMethodNormalizer::normalize(
                    $first->metodePembayaran?->kode ?? $first->kode_metode,
                    $first->metodePembayaran?->nama_metode,
                );

                return [
                    // The normalized code is the stable identity. Historical IDs
                    // can legitimately differ for one semantic method, so the
                    // merged bucket is keyed by its normalized code (unique and
                    // stable for chart keys, legend, and export).
                    'id' => $code,
                    'nama_metode' => $method['label'],
                    'kode' => $code,
                    'amount' => round((float) $group->sum(fn (Pembayaran $payment) => (float) $payment->amount_received - (float) $payment->change_amount), 2),
                    'transactions' => $group->count(),
                    'gross_amount' => round((float) $group->sum('amount_received'), 2),
                    'change_amount' => round((float) $group->sum('change_amount'), 2),
                ];
            })
            ->sortByDesc('amount')
            ->values()
            ->all();

        return [
            'from' => $from?->toDateString(),
            'to' => $to?->toDateString(),
            'total' => round((float) collect($methods)->sum('amount'), 2),
            'transactions' => (int) collect($methods)->sum('transactions'),
            'methods' => $methods,
        ];
    }

    /**
     * --- OPENING BALANCE ---
     *
     * Nilai awal saldo kas yang dikonfigurasi di sistem.
     * Biasanya di-set via seeder atau pengaturan Owner di dashboard.
     */
    public static function openingBalance(float $configuredBalance = 0.0): float
    {
        return $configuredBalance;
    }

    /**
     * --- CASH TRANSFER INTEGRITY ---
     *
     * Transfer antar akun kas:
     * - Mengurangi akun asal.
     * - Menambah akun tujuan.
     * - Netral terhadap total kas gabungan (delta +delta = 0).
     *
     * Jika transfer tidak seimbang (misal: hanya dikurangi alias tidak ditambahkan),
     * maka ada kesalahan alokasi yang harus diseksekusi manual.
     */
    public static function validateCashTransferIntegrity(float $fromDelta, float $toDelta): bool
    {
        // Transfer seharusnya: $fromDelta + $toDelta = 0 (satu negatif, satu positif).
        // Jika keduanya positif atau keduanya negatif -> ketidakseimbangan.
        return abs($fromDelta + $toDelta) < 0.01;
    }
}
