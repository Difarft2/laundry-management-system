<?php

namespace App\Services\Employee;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Rekap Harian: dua bagian terpisah dan tidak dicampur.
 *
 * - Pesanan Masuk : daftar pesanan berdasarkan tanggal dibuat (tanggal_masuk).
 * - Pembayaran Diterima : penerimaan berdasarkan tanggal pembayaran, memakai
 *   amount_applied (bukan jumlah_bayar), dan hanya pembayaran sah.
 *
 * Nilai pesanan (tagihan) dan nilai penerimaan tidak pernah dijumlahkan
 * menjadi satu angka.
 */
final class DailyRecapService
{
    /**
     * @return array<string, mixed>
     */
    public function recap(Carbon $date): array
    {
        $day = $date->toDateString();

        $orders = $this->ordersInSection($day);
        $payments = $this->paymentsSection($day);

        return [
            'date' => $day,
            // Ringkasan operasional harian (additive, tidak mengubah kontrak lama).
            'summary' => [
                'orders_in' => $orders['count'],
                'cash_in' => $payments['total_penerimaan'],
                'orders_done' => $this->ordersDoneCount($day),
                'orders_waiting' => $this->ordersWaitingCount($day),
                'unpaid_orders' => $orders['status_counts']['belum_bayar'] + $orders['status_counts']['belum_lunas'],
            ],
            'orders' => $orders,
            'payments' => $payments,
            // Daftar fokus operasional untuk tanggal yang dipilih.
            'done_orders' => $this->doneOrdersSection($day),
            'waiting_orders' => $this->waitingOrdersSection($day),
            'unpaid_orders' => $this->unpaidOrdersSection($day),
        ];
    }

    private function ordersDoneCount(string $day): int
    {
        return Pesanan::query()
            ->where('status_pesanan', 'selesai')
            ->whereDate('tanggal_selesai', $day)
            ->count();
    }

    private function ordersWaitingCount(string $day): int
    {
        return Pesanan::query()
            ->where('status_pesanan', 'menunggu')
            ->whereDate('tanggal_masuk', $day)
            ->count();
    }

    /**
     * Pesanan selesai pada tanggal dipilih (berdasarkan tanggal_selesai).
     *
     * @return array<string, mixed>
     */
    private function doneOrdersSection(string $day): array
    {
        /** @var Collection<int, Pesanan> $orders */
        $orders = Pesanan::query()
            ->where('status_pesanan', 'selesai')
            ->whereDate('tanggal_selesai', $day)
            ->with(['pembayaran' => fn ($query) => $query
                ->where('status_pembayaran', 'berhasil')
                ->whereNull('void_at')])
            ->latest('tanggal_selesai')
            ->get();

        return [
            'count' => $orders->count(),
            'items' => $orders->map(fn (Pesanan $order) => $this->mapOrderItem($order))->values()->all(),
        ];
    }

    /**
     * Pesanan yang masih menunggu pada tanggal masuk dipilih.
     *
     * @return array<string, mixed>
     */
    private function waitingOrdersSection(string $day): array
    {
        /** @var Collection<int, Pesanan> $orders */
        $orders = Pesanan::query()
            ->where('status_pesanan', 'menunggu')
            ->whereDate('tanggal_masuk', $day)
            ->with(['pembayaran' => fn ($query) => $query
                ->where('status_pembayaran', 'berhasil')
                ->whereNull('void_at')])
            ->latest('tanggal_masuk')
            ->get();

        return [
            'count' => $orders->count(),
            'items' => $orders->map(fn (Pesanan $order) => $this->mapOrderItem($order))->values()->all(),
        ];
    }

    /**
     * Pesanan masuk pada tanggal dipilih yang masih belum lunas.
     *
     * @return array<string, mixed>
     */
    private function unpaidOrdersSection(string $day): array
    {
        /** @var Collection<int, Pesanan> $orders */
        $orders = Pesanan::query()
            ->whereDate('tanggal_masuk', $day)
            ->where('status_pesanan', '!=', 'dibatalkan')
            ->with(['pembayaran' => fn ($query) => $query
                ->where('status_pembayaran', 'berhasil')
                ->whereNull('void_at')])
            ->latest('tanggal_masuk')
            ->get();

        $items = [];
        foreach ($orders as $order) {
            $item = $this->mapOrderItem($order);
            if ($item['status_pembayaran'] !== 'lunas') {
                $items[] = $item;
            }
        }

        return [
            'count' => count($items),
            'items' => $items,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapOrderItem(Pesanan $order): array
    {
        $total = (float) $order->total_harga;
        $paid = (float) $order->pembayaran->sum('amount_applied');
        $status = EmployeePayments::paymentStatus($paid, $total);

        return [
            'kode_pesanan' => $order->kode_pesanan,
            'nama_pelanggan' => $order->nama_pelanggan,
            'no_hp' => $order->no_hp,
            'status_pesanan' => $order->status_pesanan,
            'status_pembayaran' => $status,
            'total_tagihan' => round($total, 2),
            'jumlah_dibayar' => round($paid, 2),
            'sisa_tagihan' => round(max(0, $total - $paid), 2),
            'tanggal_masuk' => $order->tanggal_masuk,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function ordersInSection(string $day): array
    {
        /** @var Collection<int, Pesanan> $orders */
        $orders = Pesanan::query()
            ->whereDate('tanggal_masuk', $day)
            ->with(['pembayaran' => fn ($query) => $query
                ->where('status_pembayaran', 'berhasil')
                ->whereNull('void_at')])
            ->latest('tanggal_masuk')
            ->get();

        $items = [];
        $counts = ['belum_bayar' => 0, 'belum_lunas' => 0, 'lunas' => 0];
        $totalTagihan = 0.0;
        $totalDibayar = 0.0;

        foreach ($orders as $order) {
            $total = (float) $order->total_harga;
            $paid = (float) $order->pembayaran->sum('amount_applied');
            $status = EmployeePayments::paymentStatus($paid, $total);
            $sisa = round(max(0, $total - $paid), 2);

            $counts[$status]++;
            $totalTagihan += $total;
            $totalDibayar += $paid;

            $items[] = [
                'kode_pesanan' => $order->kode_pesanan,
                'nama_pelanggan' => $order->nama_pelanggan,
                'no_hp' => $order->no_hp,
                'status_pesanan' => $order->status_pesanan,
                'status_pembayaran' => $status,
                'total_tagihan' => round($total, 2),
                'jumlah_dibayar' => round($paid, 2),
                'sisa_tagihan' => $sisa,
                'tanggal_masuk' => $order->tanggal_masuk,
            ];
        }

        return [
            'count' => count($items),
            'items' => $items,
            'status_counts' => $counts,
            'total_tagihan' => round($totalTagihan, 2),
            'total_dibayar' => round($totalDibayar, 2),
            'total_sisa' => round($totalTagihan - $totalDibayar, 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentsSection(string $day): array
    {
        /** @var Collection<int, Pembayaran> $payments */
        $payments = EmployeePayments::successful()
            ->whereDate('tanggal_pembayaran', $day)
            ->with(['pesanan', 'metodePembayaran'])
            ->orderByDesc('tanggal_pembayaran')
            ->get();

        $items = $payments->map(fn (Pembayaran $payment) => [
            'kode_pembayaran' => $payment->kode_pembayaran,
            'kode_pesanan' => $payment->pesanan?->kode_pesanan,
            'nama_pelanggan' => $payment->pesanan?->nama_pelanggan,
            'nama_metode' => $payment->metodePembayaran?->nama_metode,
            'jenis_pembayaran' => $payment->jenis_pembayaran,
            'jumlah' => round((float) $payment->amount_applied, 2),
            'tanggal_pembayaran' => $payment->tanggal_pembayaran,
        ])->values()->all();

        $methods = $payments
            ->groupBy('id_metode_pembayaran')
            ->map(function (Collection $group) {
                /** @var Pembayaran $first */
                $first = $group->first();

                return [
                    'id_metode_pembayaran' => $first->id_metode_pembayaran,
                    'nama_metode' => $first->metodePembayaran?->nama_metode ?? 'Tanpa metode',
                    'jumlah_transaksi' => $group->count(),
                    'total' => round((float) $group->sum('amount_applied'), 2),
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        return [
            'count' => $payments->count(),
            'items' => $items,
            'total_penerimaan' => round((float) $payments->sum('amount_applied'), 2),
            'methods' => $methods,
        ];
    }
}
