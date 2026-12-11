<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Saldo awal gabungan (satu nilai untuk seluruh kas).
 *
 * Berbeda dari `CashAccountOpeningBalance` yang menyimpan saldo awal per
 * akun kas, tabel ini hanya menyimpan satu nilai gabungan. Riwayat koreksi
 * disimpan sebagai baris baru dengan status `active`/`corrected`, sehingga
 * nilai lama tidak pernah dihapus atau ditimpa.
 */
class FinanceOpeningBalance extends Model
{
    use HasFactory;

    protected $table = 'finance_opening_balances';

    protected $primaryKey = 'id_opening_balance';

    protected $fillable = [
        'amount',
        'effective_date',
        'status',
        'superseded_by_id',
        'corrected_from_id',
        'reason',
        'evidence_ref',
        'created_by',
        'created_by_name',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'effective_date' => 'date',
            'recorded_at' => 'datetime',
        ];
    }
}
