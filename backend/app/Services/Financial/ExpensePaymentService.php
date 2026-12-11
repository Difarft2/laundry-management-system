<?php

namespace App\Services\Financial;

use App\Models\CashAccount;
use App\Models\ExpensePayment;
use App\Models\Pengeluaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * ExpensePaymentService — pembayaran pengeluaran (kas keluar) & pembatalannya.
 *
 * Mendukung pembayaran sebagian (partial). Setiap pembayaran:
 * 1. membuat expense_payments (idempotent),
 * 2. membuat cash_ledger_entries arus keluar,
 * 3. memperbarui paid_amount & payment_status pengeluaran.
 *
 * Pengeluaran dengan status_pengeluaran = 'dibatalkan' tidak dapat dibayar.
 */
final class ExpensePaymentService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function pay(Pengeluaran $pengeluaran, array $data, ?int $actorId = null, ?string $actorName = null): ExpensePayment
    {
        return DB::transaction(function () use ($pengeluaran, $data, $actorId, $actorName) {
            $locked = Pengeluaran::whereKey($pengeluaran->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status_pengeluaran === 'dibatalkan') {
                throw ValidationException::withMessages([
                    'id_pengeluaran' => 'Pengeluaran yang dibatalkan tidak dapat dibayar.',
                ]);
            }

            $idempotencyKey = $data['idempotency_key'] ?? null;
            if ($idempotencyKey) {
                $existing = ExpensePayment::where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    return $existing;
                }
            }

            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran harus lebih dari nol.',
                ]);
            }

            $remaining = (float) $locked->jumlah - (float) ($locked->paid_amount ?? 0);
            if ($amount > round($remaining, 2) + 0.01) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran melebihi sisa pengeluaran (sisa '.number_format($remaining, 2, ',', '.').').',
                ]);
            }

            $account = ! empty($data['cash_account_id'])
                ? CashAccount::findOrFail($data['cash_account_id'])
                : CashLedgerService::resolveAccount(null, 'tunai');

            $payment = ExpensePayment::create([
                'id_pengeluaran' => $locked->id_pengeluaran,
                'cash_account_id' => $account->id_cash_account,
                'amount' => $amount,
                'paid_at' => $data['paid_at'] ?? now(),
                'payment_method' => $data['payment_method'] ?? null,
                'reference' => $data['reference'] ?? null,
                'evidence' => $data['evidence'] ?? null,
                'note' => $data['note'] ?? null,
                'idempotency_key' => $idempotencyKey,
                'status' => 'posted',
                'actor_id' => $actorId,
                'actor_name' => $actorName,
            ]);

            $entry = CashLedgerService::recordExpenseCashOut(
                amount: $amount,
                idPengeluaran: $locked->id_pengeluaran,
                description: 'Pembayaran pengeluaran '.$locked->kode_pengeluaran,
                actorId: $actorId,
                cashAccountId: $account->id_cash_account,
                idempotencyKey: 'expense-payment-'.$payment->id_expense_payment,
            );

            $payment->forceFill(['ledger_entry_id' => $entry->id_ledger_entry])->save();

            self::refreshExpensePaymentState($locked);

            return $payment->refresh();
        });
    }

    /**
     * Batalkan (void) satu pembayaran pengeluaran; ledger entry di-void.
     */
    public static function void(ExpensePayment $payment, string $reason, ?int $actorId = null): ExpensePayment
    {
        return DB::transaction(function () use ($payment, $reason, $actorId) {
            $locked = ExpensePayment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === 'void') {
                return $locked;
            }

            $locked->forceFill([
                'status' => 'void',
                'void_at' => now(),
                'void_by' => $actorId,
                'void_reason' => $reason,
            ])->save();

            if ($locked->ledger_entry_id) {
                \App\Models\CashLedgerEntry::whereKey($locked->ledger_entry_id)->update([
                    'status' => 'void',
                    'void_at' => now(),
                    'void_by' => $actorId,
                    'void_reason' => $reason,
                ]);
            }

            $pengeluaran = Pengeluaran::whereKey($locked->id_pengeluaran)->lockForUpdate()->firstOrFail();
            self::refreshExpensePaymentState($pengeluaran);

            return $locked->refresh();
        });
    }

    /**
     * Hitung ulang paid_amount/payment_status dari pembayaran posted.
     */
    private static function refreshExpensePaymentState(Pengeluaran $pengeluaran): void
    {
        $paid = (float) ExpensePayment::query()
            ->where('id_pengeluaran', $pengeluaran->id_pengeluaran)
            ->where('status', 'posted')
            ->sum('amount');

        $total = (float) $pengeluaran->jumlah;

        $status = match (true) {
            $paid <= 0 => 'unpaid',
            $paid + 0.01 >= $total => 'paid',
            default => 'partial',
        };

        $pengeluaran->forceFill([
            'paid_amount' => round($paid, 2),
            'payment_status' => $status,
            'paid_at' => $paid > 0 ? ($pengeluaran->paid_at ?? now()) : null,
            'last_payment_at' => $paid > 0 ? now() : null,
            'payment_verified' => $status === 'paid',
        ])->save();
    }
}
