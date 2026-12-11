<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Financial\FinancialMetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Rekap keuangan sederhana.
 *
 * Hanya menyediakan rekap pemasukan berdasarkan metode pembayaran.
 * Laba Rugi dan Arus Kas sudah tidak lagi menjadi fitur aplikasi.
 */
final class FinanceReportController extends Controller
{
    /** Rekap pemasukan berdasarkan metode pembayaran untuk halaman Laporan. */
    public function metodePembayaran(Request $request): JsonResponse
    {
        $period = $request->string('period', 'bulanan')->toString();
        $now = now();
        [$from, $to] = match ($period) {
            'harian' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'mingguan' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'bulanan' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'rentang' => [
                Carbon::parse($request->input('start_date', $now->toDateString()))->startOfDay(),
                Carbon::parse($request->input('end_date', $now->toDateString()))->endOfDay(),
            ],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };

        return response()->json([
            'success' => true,
            'data' => array_merge([
                'period' => $period,
            ], FinancialMetricsService::paymentMethodBreakdown($from, $to)),
            'notes' => [
                'amount' => 'Kas bersih = amount_received - change_amount; hanya pembayaran berhasil, tidak void, dan tidak terhapus.',
                'settlement_status' => 'Tabel pembayaran belum memiliki status settlement QRIS/e-wallet. Rekap memperlakukan pembayaran berstatus berhasil sebagai diterima.',
            ],
        ]);
    }
}
