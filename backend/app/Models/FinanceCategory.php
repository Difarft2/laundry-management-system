<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceCategory extends Model
{
    use HasFactory;

    protected $table = 'finance_categories';

    protected $primaryKey = 'id_finance_category';

    protected $fillable = [
        'kode_kategori',
        'nama_kategori',
        'jenis',
        'sumber',
        'is_active',
        'is_locked',
        'deskripsi',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'bool',
            'is_locked' => 'bool',
        ];
    }
}
