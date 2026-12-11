<?php

namespace App\Services\Financial;

use App\Models\CashAccount;
use App\Models\FinanceReconciliation;
use App\Models\FinanceReconciliationEvent;
use Illuminate\Support\Facades\DB;

/**
 * ReconciliationService — rekonsiliasi kas sistem vs kas fisik/bank.
 *
 * system_balance dihitung dari ledger akun kas pada rentang periode;
 * actual_balance diinput manual; difference = actual - system.
 */
final class ReconciliationService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function create(array $data, ?int $actorId = null, ?string $actorName = null): FinanceReconciliation
    {
        return DB::transaction(function () use ($data, $actorId, $actorName) {
            $scope = $data['scope'] ?? 'ad_hoc';
            $accountId = $data['cash_account_id'] ?? null;

            $systemBalance = array_key_exists('system_balance', $data) && $data['system_balance'] !== null
                ? (float) $data['system_balance']
                : self::systemBalance($accountId, $data['period_start'], $data['period_end']);

            $actual = (float) $data['actual_balance'];
            $difference = round($actual - $systemBalance, 2);

            $reconciliation = FinanceReconciliation::create([
                'cash_account_id' => $accountId,
                'scope' => $scope,
                'period_start' => $data['period_start'],
                'period_end' => $data['period_end'],
                'system_balance' => round($systemBalance, 2),
                'actual_balance' => round($actual, 2),
                'difference_amount' => $difference,
                'status' => 'open',
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
                'evidence_ref' => $data['evidence_ref'] ?? null,
                'created_by' => $actorId,
                'created_by_name' => $actorName,
            ]);

            self::log($reconciliation, 'created', null, 'open', $data['notes'] ?? null, $actorId, $actorName);

            return $reconciliation->refresh();
        });
    }

    /**
     * Ubah status rekonsiliasi (open → investigated → resolved/acknowledged).
     */
    public static function transition(FinanceReconciliation $reconciliation, string $status, ?string $reason, ?int $actorId = null, ?string $actorName = null): FinanceReconciliation
    {
        return DB::transaction(function () use ($reconciliation, $status, $reason, $actorId, $actorName) {
            $locked = FinanceReconciliation::whereKey($reconciliation->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            $locked->status = $status;
            if (in_array($status, ['resolved', 'acknowledged'], true)) {
                $locked->resolved_by = $actorId;
                $locked->resolved_by_name = $actorName;
                $locked->resolved_at = now();
            }
            if ($reason) {
                $locked->reason = $reason;
            }
            $locked->save();

            self::log($locked, 'status_changed', $from, $status, $reason, $actorId, $actorName);

            return $locked->refresh();
        });
    }

    /**
     * Saldo sistem untuk akun/periode (atau gabungan bila akun null).
     */
    public static function systemBalance(?int $cashAccountId, string $periodStart, string $periodEnd): float
    {
        if ($cashAccountId) {
            // Saldo awal + mutasi s.d. akhir periode.
            $opening = (float) \App\Models\CashAccountOpeningBalance::query()
                ->where('cash_account_id', $cashAccountId)
                ->where('status', 'active')
                ->orderByDesc('effective_date')
                ->value('amount');

            $net = (float) \App\Models\CashLedgerEntry::query()
                ->where('cash_account_id', $cashAccountId)
                ->where('status', 'posted')
                ->whereBetween('occurred_at', [$periodStart.' 00:00:00', $periodEnd.' 23:59:59'])
                ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END), 0) as net")
                ->value('net');

            return round($opening + $net, 2);
        }

        $total = 0.0;
        foreach (CashAccount::pluck('id_cash_account') as $id) {
            $total += self::systemBalance((int) $id, $periodStart, $periodEnd);
        }

        return round($total, 2);
    }

    private static function log(
        FinanceReconciliation $reconciliation,
        string $action,
        ?string $from,
        ?string $to,
        ?string $reason,
        ?int $actorId,
        ?string $actorName,
    ): void {
        FinanceReconciliationEvent::create([
            'finance_reconciliation_id' => $reconciliation->id_finance_reconciliation,
            'action' => $action,
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'actor_id' => $actorId,
            'actor_name' => $actorName,
            'occurred_at' => now(),
        ]);
    }
}
