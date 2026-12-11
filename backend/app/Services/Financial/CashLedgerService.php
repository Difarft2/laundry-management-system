<?php

namespace App\Services\Financial;

use App\Models\CashAccount;
use App\Models\CashAccountOpeningBalance;
use App\Models\CashLedgerEntry;
use App\Models\CashReceipt;
use App\Models\CashTransfer;
use App\Models\FinanceCategory;
use App\Models\Pembayaran;
use App\Models\Refund;
use App\Models\RefundEvent;
use Illuminate\Support\Facades\DB;

/**
 * CashLedgerService — SINGLE POINT of KAS yang memanfaatkan cash_accounts,
 * cash_ledger_entries, cash_transfers, cash_receipts, finance_categories.
 *
 * Setiap mutasi kas harus melalui service ini agar:
 * 1. ledger entry selalu terbuat (dengan idempotency_key) — tidak ada double posting;
 * 2. akun kas yang tepat dipilih (tunai/bank/e_wallet) sesuai metode pembayaran;
 * 3. kategori arus kas tercatat untuk pelaporan.
 *
 * Prinsip: penerimaan pelanggan, modal, pinjaman, pembayaran pengeluaran,
 * refund, dan transfer internal semuanya tercatat di cash_ledger_entries.
 *
 * Gross cash in = amount_received; net revenue cash impact = amount_received - change.
 */
final class CashLedgerService
{
    /** Pemetaan metode pembayaran ke tipe akun kas default. */
    private const ACCOUNT_BY_METHOD = [
        'tunai' => 'tunai',
        'cash' => 'tunai',
        'transfer_bank' => 'bank',
        'bank' => 'bank',
        'qris' => 'e_wallet',
        'e_wallet' => 'e_wallet',
        'ewallet' => 'e_wallet',
    ];

    /**
     * Pilih akun kas berdasarkan tipe/kode metode; fallback ke akun pertama.
     */
    public static function resolveAccount(?string $kodeMetode = null, ?string $tipeAkun = null): CashAccount
    {
        $tipe = $tipeAkun ?? self::ACCOUNT_BY_METHOD[strtolower((string) $kodeMetode)] ?? 'tunai';

        return CashAccount::query()
            ->where('tipe_akun', $tipe)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id_cash_account')
            ->first()
            ?? CashAccount::query()->orderBy('id_cash_account')->firstOrFail();
    }

    /**
     * Pastikan kategori arus kas ada (system categories di-seed, namun
     * kategori cash-out dibuat idempotent di sini agar aman tanpa seed ulang).
     */
    public static function ensureCategory(string $kode, string $nama, string $jenis): FinanceCategory
    {
        return FinanceCategory::firstOrCreate(
            ['kode_kategori' => $kode],
            [
                'nama_kategori' => $nama,
                'jenis' => $jenis,
                'sumber' => 'system',
                'is_active' => true,
                'is_locked' => false,
            ]
        );
    }

    /**
     * Catat penerimaan kas dari pembayaran pelanggan (DP/Angsuran/Lunas).
     * Ledger amount = amount_received - change_amount (net cash actually kept).
     */
    public static function recordPaymentCashIn(Pembayaran $payment): CashLedgerEntry
    {
        $account = self::resolveAccount($payment->kode_metode);

        $isDP = $payment->jenis_pembayaran === 'dp'
            || ($payment->jenis_pembayaran !== 'pelunasan');

        $category = $isDP
            ? self::ensureCategory('CIN-DP', 'Uang Muka Pelanggan', 'cash_in')
            : self::ensureCategory('CIN-PAYMENT', 'Pembayaran Pelanggan', 'cash_in');

        $netAmount = (float) $payment->amount_received - (float) $payment->change_amount;
        $key = 'payment-in-'.$payment->id_pembayaran;

        $entry = CashLedgerEntry::firstOrCreate(
            ['idempotency_key' => $key],
            [
                'cash_account_id' => $account->id_cash_account,
                'direction' => 'in',
                'entry_type' => 'external_in',
                'source_type' => 'payment',
                'source_id' => $payment->id_pembayaran,
                'source_ref' => $payment->kode_pembayaran,
                'amount' => $netAmount,
                'occurred_at' => $payment->tanggal_pembayaran ?? now(),
                'finance_category_id' => $category->id_finance_category,
                'description' => 'Penerimaan kas: '.$payment->kode_pembayaran,
                'actor_id' => $payment->id_user,
                'status' => 'posted',
            ]
        );

        CashReceipt::firstOrCreate(
            ['idempotency_key' => $key],
            [
                'kode_receipt' => 'RCPT-'.$payment->kode_pembayaran,
                'cash_account_id' => $account->id_cash_account,
                'finance_category_id' => $category->id_finance_category,
                'amount' => $netAmount,
                'received_at' => $payment->tanggal_pembayaran ?? now(),
                'source_type' => 'payment',
                'source_id' => $payment->id_pembayaran,
                'reference' => $payment->kode_pembayaran,
                'description' => 'Cash receipt: '.$payment->kode_pembayaran,
                'actor_id' => $payment->id_user,
                'status' => 'posted',
                'ledger_entry_id' => $entry->id_ledger_entry,
            ]
        );

        return $entry;
    }

    /**
     * Catat arus kas keluar untuk expense yang dibayar.
     */
    public static function recordExpenseCashOut(
        float $amount,
        ?int $idPengeluaran = null,
        string $description = 'Pengeluaran',
        ?int $actorId = null,
        ?int $cashAccountId = null,
        ?string $idempotencyKey = null,
    ): CashLedgerEntry {
        $account = $cashAccountId
            ? CashAccount::findOrFail($cashAccountId)
            : self::resolveAccount(null, 'tunai');

        $category = self::ensureCategory('COY-EXPENSE', 'Pembayaran Pengeluaran', 'cash_out');
        $key = $idempotencyKey ?: 'expense-out-'.$idPengeluaran.'-'.now()->format('YmdHisu');

        return CashLedgerEntry::firstOrCreate(
            ['idempotency_key' => $key],
            [
                'cash_account_id' => $account->id_cash_account,
                'direction' => 'out',
                'entry_type' => 'external_out',
                'source_type' => 'expense',
                'source_id' => $idPengeluaran,
                'source_ref' => $idPengeluaran ? 'EXP-'.$idPengeluaran : null,
                'amount' => abs($amount),
                'occurred_at' => now(),
                'finance_category_id' => $category->id_finance_category,
                'description' => $description,
                'actor_id' => $actorId,
                'status' => 'posted',
            ]
        );
    }

    /**
     * Catat arus kas keluar untuk refund yang dibayar.
     */
    public static function recordRefundPaid(Refund $refund, ?int $cashAccountId = null): CashLedgerEntry
    {
        $account = $cashAccountId
            ? CashAccount::findOrFail($cashAccountId)
            : self::resolveAccount(null, 'tunai');

        $category = self::ensureCategory('COY-REFUND', 'Pengembalian Dana Refund', 'cash_out');
        $key = 'refund-paid-'.$refund->id_refund;

        return CashLedgerEntry::firstOrCreate(
            ['idempotency_key' => $key],
            [
                'cash_account_id' => $account->id_cash_account,
                'direction' => 'out',
                'entry_type' => 'external_out',
                'source_type' => 'refund',
                'source_id' => $refund->id_refund,
                'source_ref' => $refund->kode_refund,
                'amount' => abs((float) $refund->nominal),
                'occurred_at' => $refund->paid_at ?? now(),
                'finance_category_id' => $category->id_finance_category,
                'description' => 'Pembayaran refund: '.$refund->kode_refund,
                'actor_id' => $refund->paid_by,
                'status' => 'posted',
            ]
        );
    }

    /**
     * Transfer internal antar akun — tidak mengubah total kas gabungan.
     *
     * @return array{0: CashLedgerEntry, 1: CashLedgerEntry}
     */
    public static function recordTransfer(CashTransfer $transfer): array
    {
        $outEntry = CashLedgerEntry::firstOrCreate(
            ['idempotency_key' => 'transfer-out-'.$transfer->id_transfer],
            [
                'cash_account_id' => $transfer->from_account_id,
                'direction' => 'out',
                'entry_type' => 'transfer_out',
                'source_type' => 'transfer',
                'source_id' => $transfer->id_transfer,
                'source_ref' => $transfer->kode_transfer,
                'amount' => (float) $transfer->amount,
                'occurred_at' => $transfer->occurred_at ?? now(),
                'description' => 'Transfer keluar: '.$transfer->kode_transfer,
                'actor_id' => $transfer->actor_id,
                'status' => 'posted',
                'transfer_id' => $transfer->id_transfer,
            ]
        );

        $inEntry = CashLedgerEntry::firstOrCreate(
            ['idempotency_key' => 'transfer-in-'.$transfer->id_transfer],
            [
                'cash_account_id' => $transfer->to_account_id,
                'direction' => 'in',
                'entry_type' => 'transfer_in',
                'source_type' => 'transfer',
                'source_id' => $transfer->id_transfer,
                'source_ref' => $transfer->kode_transfer,
                'amount' => (float) $transfer->amount,
                'occurred_at' => $transfer->occurred_at ?? now(),
                'description' => 'Transfer masuk: '.$transfer->kode_transfer,
                'actor_id' => $transfer->actor_id,
                'status' => 'posted',
                'transfer_id' => $transfer->id_transfer,
            ]
        );

        $transfer->forceFill([
            'out_ledger_entry_id' => $outEntry->id_ledger_entry,
            'in_ledger_entry_id' => $inEntry->id_ledger_entry,
        ])->save();

        return [$outEntry, $inEntry];
    }

    /**
     * Saldo per akun kas.
     * Saldo = opening balance terakhir aktif + SUM(in) - SUM(out) dari ledger posted.
     */
    public static function accountBalance(int $cashAccountId): float
    {
        $opening = CashAccountOpeningBalance::query()
            ->where('cash_account_id', $cashAccountId)
            ->where('status', 'active')
            ->orderByDesc('effective_date')
            ->orderByDesc('id_opening_balance')
            ->first();

        $openingAmount = (float) ($opening->amount ?? 0);

        $ledgerSum = (float) CashLedgerEntry::query()
            ->where('cash_account_id', $cashAccountId)
            ->where('status', 'posted')
            ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END), 0) as net")
            ->value('net');

        return round($openingAmount + $ledgerSum, 2);
    }

    /**
     * Saldo total gabungan semua akun kas aktif.
     * Transfer internal tidak mengubah total ini.
     *
     * @deprecated Gunakan FinancialMetricsService::combinedCashBalance() sebagai
     *             single source of truth. Method ini hanya delegasi agar tidak
     *             ada dua definisi saldo gabungan (audit H1).
     */
    public static function combinedBalance(): float
    {
        return FinancialMetricsService::combinedCashBalance();
    }

    /**
     * Verifikasi integritas transfer: dua ledger entry (out + in) nominal sama.
     */
    public static function verifyTransferIntegrity(int $transferId): bool
    {
        $transfer = CashTransfer::findOrFail($transferId);

        $entries = CashLedgerEntry::where('transfer_id', $transferId)->get();

        return $entries->count() === 2
            && abs((float) $entries->sum('amount') - (float) $transfer->amount * 2) < 0.01
            && (bool) $transfer->out_ledger_entry_id
            && (bool) $transfer->in_ledger_entry_id;
    }
}
