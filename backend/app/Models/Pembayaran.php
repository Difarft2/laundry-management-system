<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pembayaran extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    protected $fillable = [
        'id_pesanan',
        'id_metode_pembayaran',
        'id_user',
        'kode_pembayaran',
        'jumlah_bayar',
        'idempotency_key',
        'payload_hash',
        'jenis_pembayaran',
        'status_pembayaran',
        'tanggal_pembayaran',
        'catatan',
        'amount_received',
        'amount_applied',
        'change_amount',
        'kode_metode',
        'id_percobaan',
        'parent_attempt_id',
        'attempt_no',
        'is_latest_attempt',
        'sumber',
        'expires_at',
        'expired_at',
        'expired_by',
        'verified_at',
        'verified_by',
        'rejected_at',
        'rejected_by',
        'rejection_reason',
        'reopened_at',
        'reopened_by',
        'reopen_reason',
        'reopen_count',
        'void_at',
        'void_by',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_bayar' => 'decimal:2',
            'tanggal_pembayaran' => 'datetime',
            'amount_received' => 'decimal:2',
            'amount_applied' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'idempotency_key' => 'string',
            'is_latest_attempt' => 'bool',
            'expires_at' => 'datetime',
            'expired_at' => 'datetime',
            'verified_at' => 'datetime',
            'rejected_at' => 'datetime',
            'reopened_at' => 'datetime',
            'void_at' => 'datetime',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(
            Pesanan::class,
            'id_pesanan',
            'id_pesanan'
        );
    }

    public function metodePembayaran(): BelongsTo
    {
        return $this->belongsTo(
            MetodePembayaran::class,
            'id_metode_pembayaran',
            'id_metode_pembayaran'
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function parentAttempt(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_attempt_id', 'id_pembayaran');
    }

    public function childAttempts(): HasMany
    {
        return $this->hasMany(self::class, 'parent_attempt_id', 'id_pembayaran');
    }
}
