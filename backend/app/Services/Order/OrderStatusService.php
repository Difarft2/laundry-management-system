<?php

namespace App\Services\Order;

use App\Exceptions\OrderTransitionException;
use App\Models\Pesanan;
use App\Models\ProsesLaundry;
use Illuminate\Support\Facades\Auth;

/**
 * Satu-satunya jalur penulisan perubahan status pesanan.
 *
 * Service ini hanya mengatur status utama (`pesanan.status_pesanan`).
 * Tahapan proses laundry (`status_proses`) disimpan untuk keperluan
 * histori/riwayat, tetapi transisi operasional didasarkan hanya pada
 * status utama sesuai {@see OrderStatusFlow}.
 *
 * - hanya transisi utama divalidasi;
 * - riwayat status selalu dicatat;
 * - `completed_at`, `completed_by`, dan `tanggal_selesai` diisi saat selesai;
 * - status_proses diperbarui secara sinkron jika status utama berubah,
   tetapi tidak memvalidasi transisi proses.
 */
final class OrderStatusService
{
    public function __construct(private readonly OrderStatusFlow $flow)
    {
    }

    /**
     * Terapkan perubahan status pada pesanan yang sudah dikunci pemanggil.
     *
     * Pemanggil wajib membungkus pemanggilan ini dalam DB::transaction dan
     * mengambil ulang pesanan dengan lockForUpdate().
     *
     * @return array{status_lama: string, status_baru: string, status_proses: ?string}
     *
     * @throws OrderTransitionException
     */
    public function apply(
        Pesanan $order,
        ?string $statusPesanan = null,
        ?string $statusProses = null,
        ?string $keterangan = null,
        ?int $userId = null,
        ?int $idDetailPesanan = null,
    ): array {
        $statusProses = $statusProses !== '' ? $statusProses : null;
        $statusBaru = $statusPesanan !== null && $statusPesanan !== ''
            ? $statusPesanan
            : null;

        if ($statusBaru === null || !in_array($statusBaru, $this->flow->mainStatuses(), true)) {
            throw new OrderTransitionException('Status pesanan tidak valid.');
        }

        $userId ??= Auth::id();

        $idDetails = $order->detailPesanan()->pluck('id_detail_pesanan')->all();

        // Pastikan setiap detail pesanan memiliki baris proses.
        if ($idDetails !== []) {
            $existing = ProsesLaundry::whereIn('id_detail_pesanan', $idDetails)
                ->pluck('id_detail_pesanan')
                ->all();

            foreach (array_diff($idDetails, $existing) as $idDetail) {
                ProsesLaundry::create([
                    'id_detail_pesanan' => $idDetail,
                    'status_proses' => 'menunggu',
                ]);
            }
        }

        /** @var \Illuminate\Database\Eloquent\Collection<int, ProsesLaundry> $prosesList */
        $prosesList = ProsesLaundry::whereIn('id_detail_pesanan', $idDetails)
            ->lockForUpdate()
            ->get();

        //Sinkronkan status_proses ke representasi utama agar konsisten.
        $statusLama = $order->status_pesanan;
        $targetProses = $statusProses;
        if ($targetProses === null) {
            // gunakan representasi utama berdasarkan flow; default ke menunggu
            // hanya saat status berubah, bukan untuk pembaruan no-op.
            $targetProses = $statusLama !== $statusBaru
                ? ($this->flow->processOfMain($statusBaru) ?? 'menunggu')
                : ($this->flow->processOfMain($statusLama) ?? 'menunggu');
        }

        if ($targetProses === null) {
            throw new OrderTransitionException('Status proses tidak dapat diturunkan dari status pesanan.');
        }

        if ($statusLama === $statusBaru) {
            throw new OrderTransitionException('Status pesanan sudah menggunakan status tersebut.');
        }

        if (in_array($statusLama, ['selesai', 'dibatalkan'], true)) {
            throw new OrderTransitionException(
                'Status pesanan yang sudah selesai atau dibatalkan tidak dapat diubah.'
            );
        }

        if (!$this->flow->canChangeMain($statusLama, $statusBaru)) {
            throw new OrderTransitionException(
                "Transisi status {$statusLama} ke {$statusBaru} tidak diizinkan."
            );
        }

        foreach ($prosesList as $proses) {
            $sebelumnya = $proses->status_proses;

            $proses->update([
                'status_proses' => $targetProses,
                'id_user' => $userId,
                'mulai_proses' => $proses->mulai_proses
                    ?? ($targetProses === 'menunggu' ? null : now()),
                'selesai_proses' => $targetProses === 'selesai'
                    ? ($proses->selesai_proses ?? now())
                    : $proses->selesai_proses,
            ]);

            $proses->riwayatProses()->create([
                'id_user' => $userId,
                'status_sebelumnya' => $sebelumnya,
                'status_selanjutnya' => $targetProses,
                'keterangan' => $keterangan,
                'tanggal_perubahan' => now(),
            ]);
        }

        if ($statusLama !== $statusBaru) {
            $order->update([
                'status_pesanan' => $statusBaru,
                'tanggal_selesai' => $statusBaru === 'selesai'
                    ? ($order->tanggal_selesai ?? now())
                    : $order->tanggal_selesai,
                'completed_at' => $statusBaru === 'selesai'
                    ? ($order->completed_at ?? now())
                    : $order->completed_at,
                'completed_by' => $statusBaru === 'selesai'
                    ? ($order->completed_by ?? $userId)
                    : $order->completed_by,
            ]);

            $order->riwayatStatus()->create([
                'id_user' => $userId,
                'status_sebelumnya' => $statusLama,
                'status_selanjutnya' => $statusBaru,
                'keterangan' => $keterangan,
                'tanggal_perubahan' => now(),
            ]);
        }

        return [
            'status_lama' => $statusLama,
            'status_baru' => $statusBaru,
            'status_proses' => $targetProses,
        ];
    }
}