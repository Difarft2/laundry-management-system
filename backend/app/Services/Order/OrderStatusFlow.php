<?php

namespace App\Services\Order;

/**
 * Aturan transisi status utama pesanan laundry.
 * Konsep tahapan proses (pencucian, pengeringan, finishing) telah dihapus.
 * Seluruh progres operasional menggunakan satu sumber status: status_pesanan.
 *
 * Alur utama: menunggu → diproses → siap_diambil → selesai.
 * Status `dibatalkan` adalah status terminal.
 *
 * `siap_diambil` adalah titik serah-terima: pekerjaan laundry sudah selesai,
 * tetapi pesanan belum diserahkan (diambil sendiri atau diantar kurir).
 * Status utama `selesai` baru dicapai setelah serah-terima berhasil.
 */
final class OrderStatusFlow
{
    /** Transisi status utama pesanan. */
    private const MAIN = [
        'menunggu' => ['diproses', 'dibatalkan'],
        'diproses' => ['siap_diambil'],
        'siap_diambil' => ['selesai'],
        'selesai' => [],
        'dibatalkan' => [],
    ];

    /** Transisi tahapan proses laundry (dikepalikan karena sudah dihapus). */
    private const PROCESS = [];

    /** Status proses laundry yang setara dengan setiap status pesanan. */
    private const PROCESS_OF_MAIN = [
        'menunggu' => 'menunggu',
        'diproses' => 'menunggu',
        'siap_diambil' => 'selesai',
        'selesai' => 'selesai',
        'dibatalkan' => null,
    ];

    /** Status pesanan yang setara dengan setiap tahapan proses laundry. */
    private const MAIN_OF_PROCESS = [
        'menunggu' => 'menunggu',
        'diproses' => 'menunggu',
        'siap_diambil' => 'selesai',
        'selesai' => 'siap_diambil',
        'dibatalkan' => null,
    ];

    /**
     * @return list<string>
     */
    public function mainStatuses(): array
    {
        return array_keys(self::MAIN);
    }

    /**
     * @return list<string>
     */
    public function processStatuses(): array
    {
        return [];
    }

    /**
     * @return list<string>
     */
    public function mainTransitions(string $status): array
    {
        return self::MAIN[$status] ?? [];
    }

    public function canChangeMain(string $from, string $to): bool
    {
        return in_array($to, $this->mainTransitions($from), true);
    }

    /**
     * @return list<string>
     */
    public function processTransitions(string $status): array
    {
        return [];
    }

    public function canChangeProcess(string $from, string $to): bool
    {
        return false;
    }

    public function processOfMain(string $status): ?string
    {
        return self::PROCESS_OF_MAIN[$status] ?? null;
    }

    public function mainOfProcess(string $status): ?string
    {
        return self::MAIN_OF_PROCESS[$status] ?? null;
    }
}
