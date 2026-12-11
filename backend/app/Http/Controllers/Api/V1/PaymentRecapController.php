<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Financial\FinancialMetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

final class PaymentRecapController extends Controller
{
    /** Rekap penerimaan sah menurut metode pembayaran. */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period' => ['nullable', Rule::in(['harian', 'mingguan', 'bulanan', 'rentang'])],
            'date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $period = $validated['period'] ?? 'harian';
        $anchor = isset($validated['date']) ? Carbon::parse($validated['date']) : now();
        [$from, $to] = match ($period) {
            'mingguan' => [$anchor->copy()->startOfWeek(), $anchor->copy()->endOfWeek()],
            'bulanan' => [$anchor->copy()->startOfMonth(), $anchor->copy()->endOfMonth()],
            'rentang' => [Carbon::parse($validated['start_date'] ?? $anchor)->startOfDay(), Carbon::parse($validated['end_date'] ?? $anchor)->endOfDay()],
            default => [$anchor->copy()->startOfDay(), $anchor->copy()->endOfDay()],
        };

        return response()->json([
            'success' => true,
            'data' => array_merge(['period' => $period], FinancialMetricsService::paymentMethodBreakdown($from, $to)),
            'notes' => [
                'amount' => 'Kas bersih = amount_received - change_amount; hanya pembayaran berhasil, tidak void, dan tidak terhapus.',
                'settlement_status' => 'Tabel pembayaran belum memiliki status settlement QRIS/e-wallet. Rekap memperlakukan pembayaran berstatus berhasil sebagai diterima.',
            ],
        ]);
    }
}
