<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pengeluaran extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pengeluaran';

    protected $primaryKey = 'id_pengeluaran';

    protected $fillable = [
        'kode_pengeluaran',
        'kategori',
        'deskripsi',
        'jumlah',
        'tanggal',
        'id_user',
        'kategori_id',
        'source_type',
        'source_id',
        'source_component',
        'is_automatic',
        'status_pengeluaran',
        'payment_status',
        'paid_amount',
        'paid_at',
        'payment_verified',
        'payment_verified_at',
        'payment_verified_by',
        'payment_evidence',
        'payment_note',
        'last_payment_at',
        'approval_status',
        'approval_required',
        'approved_at',
        'approved_by',
        'biaya_benar_dikeluarkan',
        'tidak_dapat_dikembalikan',
        'bukti_biaya',
        'duplicate_key',
        'status_changed_at',
        'status_changed_by',
        'status_reason',
        'void_at',
        'void_by',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'tanggal' => 'date',
            'is_automatic' => 'bool',
            'biaya_benar_dikeluarkan' => 'bool',
            'tidak_dapat_dikembalikan' => 'bool',
            'status_changed_at' => 'datetime',
            'void_at' => 'datetime',
            'paid_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'payment_verified' => 'bool',
            'payment_verified_at' => 'datetime',
            'last_payment_at' => 'datetime',
            'approval_required' => 'bool',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function getRemainingPaymentAmountAttribute(): float
    {
        $remaining = (float) $this->jumlah - (float) ($this->paid_amount ?? 0);

        return round(max(0, $remaining), 2);
    }
}
