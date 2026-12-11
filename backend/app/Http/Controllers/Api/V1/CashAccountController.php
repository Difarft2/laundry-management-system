<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CashAccount;
use App\Services\Financial\CashAccountService;
use App\Services\Financial\CashLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashAccountController extends Controller
{
    /** List akun kas, dapat difilter by tipe atau is_active. */
    public function index(Request $request): JsonResponse
    {
        $query = CashAccount::query();

        $query->when(
            $request->filled('tipe'),
            fn ($q) => $q->where('tipe_akun', $request->tipe)
        );

        $query->when(
            $request->filled('active'),
            fn ($q) => $q->where('is_active', (bool) $request->active)
        );

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        return response()->json(
            $query->latest('id_cash_account')->paginate($perPage)->withQueryString()
        );
    }

    /** Detail satu akun kas. */
    public function show(CashAccount $cashAccount): JsonResponse
    {
        $balance = CashLedgerService::accountBalance(
            (int) $cashAccount->id_cash_account
        );

        return response()->json([
            'success' => true,
            'data' => $cashAccount->load(['openingBalances']),
            'metadata' => ['current_balance' => $balance],
        ]);
    }

    /** Buat akun kas baru. */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode_akun' => ['required', 'string', 'max:30', 'unique:cash_accounts,kode_akun'],
            'nama_akun' => ['required', 'string', 'max:120'],
            'tipe_akun' => ['required', 'string', 'in:tunai,bank,e_wallet,other'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
            'metadata' => ['nullable', 'array'],
        ]);

        $account = CashAccountService::create(
            $validated,
            $request->user()?->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Akun kas berhasil dibuat.',
            'data' => $account,
        ], 201);
    }

    /** Update akun kas. */
    public function update(Request $request, CashAccount $cashAccount): JsonResponse
    {
        $validated = $request->validate([
            'kode_akun' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                'unique:cash_accounts,kode_akun,'.$cashAccount->id_cash_account,
            ],
            'nama_akun' => ['sometimes', 'required', 'string', 'max:120'],
            'tipe_akun' => ['sometimes', 'required', 'string', 'in:tunai,bank,e_wallet,other'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
            'metadata' => ['nullable', 'array'],
        ]);

        $account = CashAccountService::update(
            $cashAccount,
            $validated,
            $request->user()?->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Akun kas berhasil diperbarui.',
            'data' => $account,
        ]);
    }

    /** Nonaktifkan akun kas (tidak hapus). */
    public function destroy(CashAccount $cashAccount): JsonResponse
    {
        if (! $cashAccount->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun sudah tidak aktif.',
            ], 400);
        }

        CashAccountService::deactivate(
            $cashAccount,
            request()->user()?->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Akun kas berhasil dinonaktifkan.',
            'data' => $cashAccount,
        ]);
    }

    /** Saldo akun kas (endpoint khusus untuk UI). */
    public function balance(CashAccount $cashAccount): JsonResponse
    {
        $balance = CashLedgerService::accountBalance(
            (int) $cashAccount->id_cash_account
        );

        return response()->json([
            'success' => true,
            'data' => [
                'id_cash_account' => $cashAccount->id_cash_account,
                'kode_akun' => $cashAccount->kode_akun,
                'nama_akun' => $cashAccount->nama_akun,
                'tipe_akun' => $cashAccount->tipe_akun,
                'current_balance' => $balance,
            ],
        ]);
    }
}
