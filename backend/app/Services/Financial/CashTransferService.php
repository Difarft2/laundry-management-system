<?php

namespace App\Services\Financial;

use App\Models\CashAccount;
use App\Models\CashTransfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * CashTransferService — pemindahan dana antar akun kas.
 *
 * Transfer tidak mengubah total kas gabungan. Setiap transfer atomik
 * menghasilkan dua ledger entry (out + in) melalui CashLedgerService.
 */
final class CashTransferService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function create(array $data, ?int $actorId = null, ?string $actorName = null): CashTransfer
    {
        return DB::transaction(function () use ($data, $actorId, $actorName) {
            $from = CashAccount::findOrFail($data['from_account_id']);
            $to = CashAccount::findOrFail($data['to_account_id']);

            if ((int) $from->id_cash_account === (int) $to->id_cash_account) {
                throw ValidationException::withMessages([
                    'to_account_id' => 'Akun asal dan tujuan tidak boleh sama.',
                ]);
            }

            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal transfer harus lebih dari nol.',
                ]);
            }

            // Idempotency: cegah transfer ganda dengan kunci yang sama.
            if (! empty($data['idempotency_key'])) {
                $existing = CashTransfer::where('idempotency_key', $data['idempotency_key'])->first();
                if ($existing) {
                    return $existing->load(['fromAccount', 'toAccount']);
                }
            }

            $transfer = CashTransfer::create([
                'kode_transfer' => 'TRF-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'from_account_id' => $from->id_cash_account,
                'to_account_id' => $to->id_cash_account,
                'amount' => $amount,
                'occurred_at' => $data['occurred_at'] ?? now(),
                'description' => $data['description'] ?? null,
                'reference' => $data['reference'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'status' => 'posted',
                'actor_id' => $actorId,
                'actor_name' => $actorName,
            ]);

            CashLedgerService::recordTransfer($transfer);

            return $transfer->refresh()->load(['fromAccount', 'toAccount']);
        });
    }
}
