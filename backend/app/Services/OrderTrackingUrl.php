<?php

namespace App\Services;

use App\Models\Pesanan;

/**
 * URL publik untuk melacak pesanan. Sumber utamanya sama dengan tautan yang
 * dipakai notifikasi WhatsApp (LANDING_URL), sehingga QR invoice dan pesan
 * WhatsApp selalu menunjuk ke halaman tracking yang sama.
 */
class OrderTrackingUrl
{
    public function for(Pesanan $order): string
    {
        $base = rtrim((string) config('services.waha.landing_url'), '/');

        if ($base === '') {
            $base = rtrim((string) config('app.url'), '/');
        }

        return $base.'/track/'.rawurlencode((string) $order->kode_pesanan);
    }
}
