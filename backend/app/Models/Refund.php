<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Refund untuk workflow Karyawan request → Owner approve → Owner pay.
 *
 * Status:
 * - diajukan: Karyawan sudah mengajukan, menunggu persetujuan Owner.
 * - disetujui: Owner menyetujui, menjadi Refund Liability.
 * - ditolak:  Owner menolak, tidak jadi refund.
 * - dibayarkan: Owner sudah membayar, mengurangi Net Service Revenue dan Kas.
 * - void: refund dibatalkan setelah disetujui/dibayarkan (koreksi).
 */
class Refund extends Model
{
    use HasFactory;

    protected $table = 'refunds';

    protected $primaryKey = 'id_refund';

    protected $fillable = [
        'kode_refund',
        'id_pesanan',
        'id_pembayaran',
        'jenis_refund',
        'nominal',
        'metode',
        'status',
        'alasan',
        'reference_number',
        'requested_by',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'paid_by',
        'paid_at',
        'void_at',
        'void_by',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'paid_at' => 'datetime',
            'void_at' => 'datetime',
        ];
    }

    /** @return BelongsTo */
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    /** @return BelongsTo */
    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }

    /** @return HasMany */
    public function refundEvents(): HasMany
    {
        return $this->hasMany(RefundEvent::class, 'id_refund', 'id_refund');
    }

    /**
     * Apakah refund ini sedang menjadi liability (disetujui, belum dibayar).
     */
    public function isLiability(): bool
    {
        return $this->status === 'disetujui' && $this->paid_at === null;
    }

    /**
     * Apakah refund sudah dibayarkan (menambah arus kas keluar).
     */
    public function isPaid(): bool
    {
        return $this->status === 'dibayarkan' && $this->paid_at !== null;
    }
}
