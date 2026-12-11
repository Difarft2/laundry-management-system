<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Pesanan;

/**
 * Membuat invoice pesanan dalam bentuk PNG.
 *
 * Isi invoice mengikuti informasi nota WhatsApp (identitas usaha, nomor nota,
 * pelanggan, rincian layanan, pembayaran, status, dan ketentuan). Perbedaannya,
 * tautan tracking diganti menjadi QR Code agar mudah dipindai dari hasil cetak.
 */
class OrderInvoiceImage
{
    private const WIDTH = 480;

    private const PADDING = 36;

    private const QR_SIZE = 200;

    private const ORDER_STATUS_LABELS = [
        'menunggu' => 'Menunggu',
        'diproses' => 'Diproses',
        'finishing' => 'Finishing',
        'siap_diambil' => 'Siap Diambil',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    public function __construct(
        private readonly OrderQrCode $qrCode,
        private readonly OrderTrackingUrl $trackingUrl,
    ) {
    }

    public function generate(Pesanan $order): string
    {
        $order->loadMissing(['detailPesanan', 'pembayaran']);

        $setting = AppSetting::first() ?? new AppSetting(AppSetting::DEFAULTS);
        $appName = (string) ($setting->nama_app ?: AppSetting::DEFAULTS['nama_app']);

        $totalPaid = (float) $order->pembayaran
            ->where('status_pembayaran', 'berhasil')
            ->sum('jumlah_bayar');
        $totalPrice = (float) $order->total_harga;
        $remaining = max(0, $totalPrice - $totalPaid);
        $isPaid = $totalPrice > 0 && $totalPaid >= $totalPrice;
        $paymentStatus = $isPaid
            ? 'LUNAS'
            : ($totalPaid > 0 ? 'BELUM LUNAS (DP)' : 'BELUM LUNAS');

        $canvas = imagecreatetruecolor(self::WIDTH, 2200);

        $white = imagecolorallocate($canvas, 255, 255, 255);
        $ink = imagecolorallocate($canvas, 17, 24, 39);
        $muted = imagecolorallocate($canvas, 107, 114, 128);
        $line = imagecolorallocate($canvas, 209, 213, 219);
        $accent = imagecolorallocate($canvas, 37, 99, 235);
        $success = imagecolorallocate($canvas, 4, 120, 87);
        $danger = imagecolorallocate($canvas, 185, 28, 28);

        imagefill($canvas, 0, 0, $white);

        // Aksen tipis di bagian atas agar identitas invoice terlihat jelas.
        imagefilledrectangle($canvas, 0, 0, self::WIDTH, 8, $accent);

        $y = 58;
        $this->centeredText($canvas, $appName, 24, $y, $ink, true);
        $y += 22;
        $this->centeredText($canvas, 'INVOICE', 10, $y, $muted, true);

        if (! empty($setting->nomor_laundry)) {
            $y += 18;
            $this->centeredText($canvas, 'Telp. '.$setting->nomor_laundry, 10, $y, $muted);
        }

        $y += 18;
        $this->dashedLine($canvas, $y, $line);
        $y += 34;

        $this->text($canvas, 'NO. NOTA', 10, self::PADDING, $y, $muted, true);
        $y += 21;
        $this->text($canvas, (string) $order->kode_pesanan, 20, self::PADDING, $y, $ink, true);
        $y += 34;

        $this->infoRow($canvas, 'PELANGGAN', (string) $order->nama_pelanggan, $y, $ink);
        $this->infoRow($canvas, 'NO. HP', (string) $order->no_hp, $y, $ink);
        $this->infoRow(
            $canvas,
            'TANGGAL MASUK',
            $order->tanggal_masuk?->format('d/m/Y - H:i') ?? '-',
            $y,
            $ink
        );
        $this->infoRow(
            $canvas,
            'ESTIMASI SELESAI',
            $order->estimasi_selesai?->format('d/m/Y - H:i') ?? '-',
            $y,
            $ink
        );
        $this->infoRow(
            $canvas,
            'STATUS PESANAN',
            self::ORDER_STATUS_LABELS[$order->status_pesanan] ?? ucfirst((string) $order->status_pesanan),
            $y,
            $ink
        );

        if (! empty($order->alamat)) {
            $this->infoRow($canvas, 'ALAMAT', (string) $order->alamat, $y, $ink);
        }

        $this->dashedLine($canvas, $y, $line);
        $y += 30;

        $this->text($canvas, 'RINCIAN LAYANAN', 11, self::PADDING, $y, $muted, true);
        $y += 28;

        $details = $order->detailPesanan->values();

        if ($details->isEmpty()) {
            $this->text($canvas, 'Tidak ada rincian layanan.', 13, self::PADDING, $y, $muted);
            $y += 26;
        }

        foreach ($details as $detail) {
            $nameLines = $this->wrapText((string) $detail->nama_layanan, 14, $this->contentWidth(), true);

            foreach ($nameLines as $nameLine) {
                $this->text($canvas, $nameLine, 14, self::PADDING, $y, $ink, true);
                $y += 19;
            }

            $quantity = $this->quantity((float) $detail->jumlah).' '.strtolower((string) $detail->satuan);
            $unitPrice = $this->money((float) $detail->harga_satuan);

            $this->text($canvas, "{$quantity} x {$unitPrice}", 11, self::PADDING, $y, $muted);
            $this->rightText(
                $canvas,
                $this->money((float) $detail->subtotal),
                13,
                $y,
                $ink,
                true
            );

            $y += 24;
        }

        $y += 6;
        $this->dashedLine($canvas, $y, $line);
        $y += 30;

        $this->summaryRow($canvas, 'Subtotal', $this->money((float) $order->subtotal), $y, $ink);
        $this->summaryRow($canvas, 'Diskon', $this->money((float) $order->diskon), $y, $ink);
        $this->summaryRow($canvas, 'Total Tagihan', $this->money($totalPrice), $y, $ink, true);
        $this->summaryRow($canvas, 'Pembayaran / DP', $this->money($totalPaid), $y, $ink);
        $this->summaryRow(
            $canvas,
            'Sisa Pembayaran',
            $this->money($remaining),
            $y,
            $remaining > 0 ? $danger : $success,
            true
        );
        $this->summaryRow(
            $canvas,
            'Status Pembayaran',
            $paymentStatus,
            $y,
            $isPaid ? $success : $danger,
            true
        );

        $y += 6;
        $this->dashedLine($canvas, $y, $line);
        $y += 26;

        $trackingUrl = $this->trackingUrl->for($order);
        $qr = imagecreatefromstring($this->qrCode->png($trackingUrl, self::QR_SIZE));

        if ($qr !== false) {
            $qrWidth = imagesx($qr);
            $qrHeight = imagesy($qr);

            imagecopy(
                $canvas,
                $qr,
                intdiv(self::WIDTH - $qrWidth, 2),
                $y,
                0,
                0,
                $qrWidth,
                $qrHeight
            );

            $y += $qrHeight + 28;
            imagedestroy($qr);
        }

        $this->centeredText($canvas, 'Scan untuk melacak pesanan', 13, $y, $ink, true);
        $y += 19;
        $this->centeredText(
            $canvas,
            'Status pesanan dapat dipantau melalui halaman tracking.',
            9,
            $y,
            $muted
        );
        $y += 26;

        $this->dashedLine($canvas, $y, $line);
        $y += 26;

        $this->text($canvas, 'KETENTUAN', 10, self::PADDING, $y, $muted, true);
        $y += 19;

        $terms = [
            'Pengaduan komplain dilayani 1x24 jam.',
            "Kerusakan luntur, berkerut, dan susut akibat proses pencucian bukan tanggung jawab {$appName}.",
            "{$appName} tidak bertanggung jawab apabila terjadi Force Majeur (banjir, kebakaran, gempa bumi, huru-hara).",
        ];

        foreach ($terms as $term) {
            foreach ($this->wrapText("- {$term}", 10, $this->contentWidth(), false) as $termLine) {
                $this->text($canvas, $termLine, 10, self::PADDING, $y, $muted);
                $y += 16;
            }

            $y += 4;
        }

        $y += 12;
        $this->centeredText($canvas, 'Terima Kasih', 13, $y, $ink, true);
        $y += 24;

        $height = $y + 12;
        $invoice = imagecrop($canvas, [
            'x' => 0,
            'y' => 0,
            'width' => self::WIDTH,
            'height' => $height,
        ]);

        if ($invoice !== false) {
            imagedestroy($canvas);
            $canvas = $invoice;
        }

        ob_start();
        imagepng($canvas);
        $png = (string) ob_get_clean();

        imagedestroy($canvas);

        return $png;
    }

    private function infoRow(\GdImage $image, string $label, string $value, int &$y, int $color): void
    {
        $this->text($image, $label, 9, self::PADDING, $y, imagecolorallocate($image, 107, 114, 128), true);
        $y += 16;

        $lines = $this->wrapText($value !== '' ? $value : '-', 14, $this->contentWidth());

        foreach ($lines as $line) {
            $this->text($image, $line, 14, self::PADDING, $y, $color, true);
            $y += 19;
        }

        $y += 6;
    }

    private function summaryRow(
        \GdImage $image,
        string $label,
        string $value,
        int &$y,
        int $color,
        bool $bold = false
    ): void {
        $size = $bold ? 13 : 11;

        $this->text($image, $label, $size, self::PADDING, $y, $color, $bold);
        $this->rightText($image, $value, $size, $y, $color, $bold);

        $y += $bold ? 26 : 22;
    }

    private function wrapText(string $text, int $size, int $maxWidth, bool $bold = false): array
    {
        $text = trim((string) preg_replace('/\s+/', ' ', $text));

        if ($text === '') {
            return [''];
        }

        $words = explode(' ', $text);
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;

            if ($this->textWidth($candidate, $size, $bold) <= $maxWidth || $current === '') {
                $current = $candidate;
                continue;
            }

            $lines[] = $current;
            $current = $word;
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines === [] ? [''] : $lines;
    }

    private function textWidth(string $value, int $size, bool $bold = false): int
    {
        $font = $this->font($bold);

        if (! $font) {
            return (int) ceil(strlen($value) * $size * 0.58);
        }

        $box = imagettfbbox($size, 0, $font, $value);

        if (! $box) {
            return 0;
        }

        return (int) ceil(max($box[2], $box[4]) - min($box[0], $box[6]));
    }

    private function text(
        \GdImage $image,
        string $value,
        int $size,
        int $x,
        int $y,
        int $color,
        bool $bold = false
    ): void {
        $font = $this->font($bold);

        if ($font) {
            imagettftext($image, $size, 0, $x, $y, $color, $font, $value);
            return;
        }

        imagestring($image, $bold ? 5 : 3, $x, $y - $size, $value, $color);
    }

    private function centeredText(
        \GdImage $image,
        string $value,
        int $size,
        int $y,
        int $color,
        bool $bold = false
    ): void {
        $x = intdiv(self::WIDTH - $this->textWidth($value, $size, $bold), 2);
        $this->text($image, $value, $size, $x, $y, $color, $bold);
    }

    private function rightText(
        \GdImage $image,
        string $value,
        int $size,
        int $y,
        int $color,
        bool $bold = false
    ): void {
        $x = self::WIDTH - self::PADDING - $this->textWidth($value, $size, $bold);
        $this->text($image, $value, $size, $x, $y, $color, $bold);
    }

    private function dashedLine(\GdImage $image, int $y, int $color): void
    {
        for ($x = self::PADDING; $x < self::WIDTH - self::PADDING; $x += 12) {
            imageline(
                $image,
                $x,
                $y,
                min($x + 6, self::WIDTH - self::PADDING),
                $y,
                $color
            );
        }
    }

    private function contentWidth(): int
    {
        return self::WIDTH - (self::PADDING * 2);
    }

    private function money(float $value): string
    {
        return 'Rp '.number_format($value, 0, ',', '.');
    }

    private function quantity(float $value): string
    {
        if (abs($value - round($value)) < 0.00001) {
            return (string) (int) round($value);
        }

        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    }

    private function font(bool $bold): ?string
    {
        $candidates = $bold
            ? [
                '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
                '/usr/share/fonts/TTF/DejaVuSans-Bold.ttf',
            ]
            : [
                '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
                '/usr/share/fonts/TTF/DejaVuSans.ttf',
            ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
