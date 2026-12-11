<?php

namespace App\Services\Employee;

use App\Models\Pesanan;
use Illuminate\Support\Carbon;

/**
 * Indikator Dashboard Karyawan: ringkas, fokus prioritas operasional hari ini.
 * Semua angka dihitung dari tabel V1; tidak ada tabel agregat duplikat.
 */
final class EmployeeDashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function metrics(?Carbon $date = null): array
    {
        $day = ($date ?? now())->toDateString();

        // Pesanan masuk hari ini = dibuat hari ini (pesanan dibatalkan tidak dihitung).
        $ordersInToday = Pesanan::query()
            ->whereDate('tanggal_masuk', $day)
            ->where('status_pesanan', '!=', 'dibatalkan')
            ->count();

        // Pesanan selesai hari ini = status selesai dengan tanggal selesai hari ini.
        $ordersDoneToday = Pesanan::query()
            ->where('status_pesanan', 'selesai')
            ->whereDate('tanggal_selesai', $day)
            ->count();

        // Beban pesanan aktif = pekerjaan yang masih berjalan saat ini.
        $activeBurden = Pesanan::query()
            ->whereIn('status_pesanan', EmployeePayments::ACTIVE_ORDER_STATUSES)
            ->count();

        // Uang masuk (bukan pendapatan): penerimaan sah hari ini memakai amount_applied.
        $cashInToday = (float) EmployeePayments::successful()
            ->whereDate('tanggal_pembayaran', $day)
            ->sum('amount_applied');

        // Perhatian pembayaran = pesanan belum lunas yang belum dibatalkan.
        $paymentAttention = EmployeePayments::unpaidOrders()->count();

        return [
            'date' => $day,
            'orders_in_today' => (int) $ordersInToday,
            'orders_done_today' => (int) $ordersDoneToday,
            'active_order_burden' => (int) $activeBurden,
            'payment_attention' => (int) $paymentAttention,
            'cash_in_today' => round($cashInToday, 2),
        ];
    }
}
