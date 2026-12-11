<?php

namespace App\Services\Financial;

use App\Models\FinanceExpenseApproval;
use App\Models\FinanceExpenseApprovalEvent;
use App\Models\Pengeluaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * ExpenseApprovalService — alur persetujuan pengeluaran.
 *
 * Pengeluaran memerlukan persetujuan bila nominalnya melewati ambang
 * (threshold) atau masuk kategori sensitif. Alur: request → approve/reject.
 */
final class ExpenseApprovalService
{
    public const DEFAULT_THRESHOLD = 500000.0;

    /** Kategori yang selalu butuh persetujuan Owner. */
    public const SENSITIVE_CATEGORIES = [
        'gaji', 'bonus', 'investasi', 'pembelian aset', 'aset', 'utang', 'pinjaman',
    ];

    /**
     * Ajukan persetujuan untuk sebuah pengeluaran.
     *
     * @param  array<string, mixed>  $data
     */
    public static function request(Pengeluaran $pengeluaran, array $data = [], ?int $actorId = null, ?string $actorName = null): FinanceExpenseApproval
    {
        return DB::transaction(function () use ($pengeluaran, $data, $actorId, $actorName) {
            $locked = Pengeluaran::whereKey($pengeluaran->getKey())->lockForUpdate()->firstOrFail();

            $existing = FinanceExpenseApproval::where('id_pengeluaran', $locked->id_pengeluaran)->first();
            if ($existing && in_array($existing->status, ['pending', 'approved'], true)) {
                return $existing;
            }

            $amount = (float) $locked->jumlah;
            $threshold = (float) ($data['threshold_amount'] ?? self::DEFAULT_THRESHOLD);
            $category = strtolower($locked->kategori ?? '');
            $isSensitive = self::isSensitiveCategory($category);

            $approval = FinanceExpenseApproval::create([
                'id_pengeluaran' => $locked->id_pengeluaran,
                'status' => 'pending',
                'amount' => $amount,
                'category_name' => $locked->kategori,
                'is_sensitive_category' => $isSensitive,
                'threshold_amount' => $threshold,
                'threshold_reason' => $data['threshold_reason'] ?? ($amount > $threshold ? 'Melebihi ambang persetujuan.' : ($isSensitive ? 'Kategori sensitif.' : null)),
                'requested_by' => $actorId,
                'requested_by_name' => $actorName,
                'requested_at' => now(),
                'evidence_ref' => $data['evidence_ref'] ?? null,
                'metadata' => $data['metadata'] ?? null,
            ]);

            self::log($approval, 'requested', null, 'pending', $actorId, $actorName, $data['reason'] ?? 'Pengajuan persetujuan pengeluaran.');

            $locked->forceFill([
                'approval_status' => 'pending',
                'approval_required' => true,
            ])->save();

            return $approval->refresh();
        });
    }

    public static function approve(FinanceExpenseApproval $approval, ?string $reason, ?int $actorId = null, ?string $actorName = null): FinanceExpenseApproval
    {
        return DB::transaction(function () use ($approval, $reason, $actorId, $actorName) {
            $locked = FinanceExpenseApproval::whereKey($approval->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus pending yang dapat disetujui.',
                ]);
            }

            $locked->forceFill([
                'status' => 'approved',
                'decided_by' => $actorId,
                'decided_by_name' => $actorName,
                'decided_at' => now(),
                'decision_reason' => $reason,
            ])->save();

            self::log($locked, 'approved', 'pending', 'approved', $actorId, $actorName, $reason);

            Pengeluaran::whereKey($locked->id_pengeluaran)->update([
                'approval_status' => 'approved',
                'approved_at' => now(),
                'approved_by' => $actorId,
            ]);

            return $locked->refresh();
        });
    }

    public static function reject(FinanceExpenseApproval $approval, ?string $reason, ?int $actorId = null, ?string $actorName = null): FinanceExpenseApproval
    {
        return DB::transaction(function () use ($approval, $reason, $actorId, $actorName) {
            $locked = FinanceExpenseApproval::whereKey($approval->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus pending yang dapat ditolak.',
                ]);
            }

            $locked->forceFill([
                'status' => 'rejected',
                'decided_by' => $actorId,
                'decided_by_name' => $actorName,
                'decided_at' => now(),
                'decision_reason' => $reason,
            ])->save();

            self::log($locked, 'rejected', 'pending', 'rejected', $actorId, $actorName, $reason);

            Pengeluaran::whereKey($locked->id_pengeluaran)->update([
                'approval_status' => 'rejected',
                'approved_at' => null,
                'approved_by' => null,
            ]);

            return $locked->refresh();
        });
    }

    public static function isSensitiveCategory(string $category): bool
    {
        foreach (self::SENSITIVE_CATEGORIES as $needle) {
            if ($needle !== '' && str_contains($category, $needle)) {
                return true;
            }
        }

        return false;
    }

    public static function requiresApproval(Pengeluaran $pengeluaran, ?float $threshold = null): bool
    {
        $threshold ??= self::DEFAULT_THRESHOLD;

        return (float) $pengeluaran->jumlah > $threshold
            || self::isSensitiveCategory(strtolower($pengeluaran->kategori ?? ''));
    }

    private static function log(
        FinanceExpenseApproval $approval,
        string $action,
        ?string $from,
        ?string $to,
        ?int $actorId,
        ?string $actorName,
        ?string $reason = null,
    ): void {
        FinanceExpenseApprovalEvent::create([
            'finance_expense_approval_id' => $approval->id_finance_expense_approval,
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
