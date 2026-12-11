<?php

namespace App\Services\Employee;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Builder;

/**
 * Aturan tunggal untuk pembacaan data Employee Experience.
 *
 * Sumber data tetap tabel V1 (pesanan, pembayaran). Tidak ada tabel duplikat.
 * Definisi "pembayaran sah" sengaja hanya memakai: status berhasil, tidak void,
 * dan tidak terhapus. Kita TIDAK memfilter is_latest_attempt maupun sumber,
 * karena keduanya bukan kontrak V1 dan bisa menyembunyikan penerimaan nyata.
 */
final class EmployeePayments
{
    /** Pesanan yang masih dikerjakan (belum selesai/dibatalkan). */
    public const ACTIVE_ORDER_STATUSES = ['menunggu', 'diproses', 'finishing', 'siap_diambil'];

    /** @return Builder<Pembayaran> */
    public static function successful(): Builder
    {
        return Pembayaran::query()
            ->where('status_pembayaran', 'berhasil')
            ->whereNull('void_at');
    }

    /**
     * Nilai yang benar-benar mengalokasi tagihan pada satu pesanan.
     * Dipakai untuk menghitung sisa tagihan, bukan jumlah_bayar.
     */
    public static function appliedForOrder(Pesanan $order): float
    {
        return (float) self::successful()
            ->where('id_pesanan', $order->id_pesanan)
            ->sum('amount_applied');
    }

    /**
     * Subquery penerimaan per pesanan untuk dipakai di klausa SQL.
     */
    public static function appliedSubquery(): string
    {
        return '(select coalesce(sum(p.amount_applied), 0) from pembayaran p'
            .' where p.id_pesanan = pesanan.id_pesanan'
            ." and p.status_pembayaran = 'berhasil'"
            .' and p.void_at is null'
            .' and p.deleted_at is null)';
    }

    /** Pesanan belum dibatalkan yang tagihannya masih bersisa. @return Builder<Pesanan> */
    public static function unpaidOrders(): Builder
    {
        return Pesanan::query()
            ->where('status_pesanan', '!=', 'dibatalkan')
            ->whereRaw('pesanan.total_harga > '.self::appliedSubquery());
    }

    /**
     * Klasifikasi status pembayaran dari nilai yang sudah dialokasikan.
     */
    public static function paymentStatus(float $applied, float $total): string
    {
        if ($applied <= 0) {
            return 'belum_bayar';
        }

        return $applied + 0.005 >= $total ? 'lunas' : 'belum_lunas';
    }
}
