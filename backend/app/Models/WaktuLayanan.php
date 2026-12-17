<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WaktuLayanan extends Model
{
    protected $table = 'waktu_layanan';

    protected $primaryKey = 'id_waktu_layanan';

    protected $fillable = [
        'nama_waktu',
        'estimasi_hari',
        'estimasi_min_jam',
        'estimasi_max_jam',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'estimasi_hari' => 'integer',
            'estimasi_min_jam' => 'integer',
            'estimasi_max_jam' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (WaktuLayanan $waktuLayanan) {
            if ($waktuLayanan->estimasi_max_jam !== null) {
                $waktuLayanan->estimasi_hari = max(
                    1,
                    (int) ceil($waktuLayanan->estimasi_max_jam / 24)
                );
            }
        });
    }

    public function layanan(): HasMany
    {
        return $this->hasMany(
            Layanan::class,
            'id_waktu_layanan',
            'id_waktu_layanan'
        );
    }
}
