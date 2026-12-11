<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pesanan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pesanan';

    protected $primaryKey = 'id_pesanan';

    protected $fillable = [
        'id_user',
        'kode_pesanan',
        'nama_pelanggan',
        'no_hp',
        'alamat',
        'tanggal_masuk',
        'estimasi_selesai',
        'tanggal_selesai',
        'status_pesanan',
        'subtotal',
        'diskon',
        'total_harga',
        'catatan',
        'customer_id',
        'tipe_diskon',
        'nilai_diskon',
        'sub_status',
        'provinsi_code',
        'kota_kabupaten_code',
        'kecamatan_code',
        'fulfillment_type',
        'nama_penerima',
        'bukti_serah_terima',
        'completed_at',
        'completed_by',
        'void_at',
        'void_by',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'datetime',
            'estimasi_selesai' => 'datetime',
            'tanggal_selesai' => 'datetime',
            'subtotal' => 'decimal:2',
            'diskon' => 'decimal:2',
            'total_harga' => 'decimal:2',
            'nilai_diskon' => 'decimal:2',
            'completed_at' => 'datetime',
            'void_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function detailPesanan(): HasMany
    {
        return $this->hasMany(
            DetailPesanan::class,
            'id_pesanan',
            'id_pesanan'
        );
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(
            Pembayaran::class,
            'id_pesanan',
            'id_pesanan'
        );
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(
            RiwayatStatusPesanan::class,
            'id_pesanan',
            'id_pesanan'
        );
    }

    public function antarJemput(): HasMany
    {
        return $this->hasMany(
            AntarJemput::class,
            'id_pesanan',
            'id_pesanan'
        );
    }
}

