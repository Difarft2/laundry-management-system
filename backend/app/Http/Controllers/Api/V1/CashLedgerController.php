<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CashAccount;
use App\Models\CashLedgerEntry;
use App\Models\CashReceipt;
use App\Models\CashTransfer;
use App\Services\Financial\CashLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashLedgerController extends Controller
{
    /** List mutasi kas, filterable by akun, tipe, tanggal, direction. */
    public function index(Request $request): JsonResponse
    {
        $query = CashLedgerEntry::query()->with('cashAccount', 'financeCategory');

        $query->when($request->filled('cash_account_id'), fn ($q) => $q->where('cash_account_id', $request->cash_account_id));
        $query->when($request->filled('direction'), fn ($q) => $q->where('direction', $request->direction));
        $query->when($request->filled('entry_type'), fn ($q) => $q->where('entry_type', $request->entry_type));
        $query->when($request->filled('source_type'), fn ($q) => $q->where('source_type', $request->source_type));
        $query->when($request->filled('status'), fn ($q) => $q->where('status', $request->status));

        if ($request->filled('from')) {
            $query->where('occurred_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->where('occurred_at', '<=', $request->to);
        }

        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);

        return response()->json(
            $query->latest('occurred_at')->latest('id_ledger_entry')->paginate($perPage)->withQueryString()
        );
    }

    /** Detail satu ledger entry. */
    public function show(CashLedgerEntry $cashLedgerEntry): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $cashLedgerEntry->load(['cashAccount', 'financeCategory', 'transfer']),
        ]);
    }

    /** Saldo gabungan semua akun kas. */
    public function combinedBalance(): JsonResponse
    {
        $combined = CashLedgerService::combinedBalance();

        return response()->json([
            'success' => true,
            'data' => ['combined_balance' => $combined],
        ]);
    }

    /** Saldo per akun kas (realtime). */
    public function accountBalances(): JsonResponse
    {
        $accounts = CashAccount::where('is_active', true)->get()->map(fn ($a) => [
            'id_cash_account' => $a->id_cash_account,
            'kode_akun' => $a->kode_akun,
            'nama_akun' => $a->nama_akun,
            'tipe_akun' => $a->tipe_akun,
            'is_default' => $a->is_default,
            'balance' => CashLedgerService::accountBalance((int) $a->id_cash_account),
        ]);

        return response()->json([
            'success' => true,
            'data' => $accounts,
        ]);
    }
}