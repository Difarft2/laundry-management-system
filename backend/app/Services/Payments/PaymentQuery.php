<?php

namespace App\Services\Payments;

use App\Models\MetodePembayaran;
use App\Models\Pembayaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class PaymentQuery
{
    /** @return Builder<Pembayaran> */
    public static function valid(): Builder
    {
        return Pembayaran::query()
            ->where('status_pembayaran', 'berhasil')
            ->whereNull('void_at');
    }

    /** @param Builder<Pembayaran> $query */
    public static function applyFilters(Builder $query, Request $request): Builder
    {
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function (Builder $query) use ($search) {
                $query->where('kode_pembayaran', 'like', "%{$search}%")
                    ->orWhere('catatan', 'like', "%{$search}%")
                    ->orWhereHas('pesanan', function (Builder $query) use ($search) {
                        $query->where('kode_pesanan', 'like', "%{$search}%")
                            ->orWhere('nama_pelanggan', 'like', "%{$search}%");
                    });
            });
        }

        foreach (['status_pembayaran', 'jenis_pembayaran'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }

        if ($request->filled('id_metode_pembayaran')) {
            $selected = MetodePembayaran::find($request->integer('id_metode_pembayaran'));
            if ($selected !== null) {
                $normalized = PaymentMethodNormalizer::normalize($selected->kode, $selected->nama_metode);
                $ids = MetodePembayaran::query()->get()
                    ->filter(fn (MetodePembayaran $method) => PaymentMethodNormalizer::normalize($method->kode, $method->nama_metode)['code'] === $normalized['code'])
                    ->pluck('id_metode_pembayaran');
                $query->whereIn('id_metode_pembayaran', $ids);
            } else {
                $query->where('id_metode_pembayaran', $request->integer('id_metode_pembayaran'));
            }
        }

        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('tanggal_pembayaran', '>=', $request->input('tanggal_mulai'));
        }
        if ($request->filled('tanggal_selesai')) {
            $query->whereDate('tanggal_pembayaran', '<=', $request->input('tanggal_selesai'));
        }

        return $query;
    }
}
