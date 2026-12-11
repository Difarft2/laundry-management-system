<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashAccount extends Model
{
    use HasFactory;

    protected $table = 'cash_accounts';

    protected $primaryKey = 'id_cash_account';

    protected $fillable = [
        'kode_akun',
        'nama_akun',
        'tipe_akun',
        'deskripsi',
        'is_default',
        'is_active',
        'metadata',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'bool',
            'is_active' => 'bool',
            'metadata' => 'array',
        ];
    }

    /** @return HasMany */
    public function ledgerEntries()
    {
        return $this->hasMany(CashLedgerEntry::class, 'cash_account_id', 'id_cash_account');
    }

    /** @return HasMany */
    public function transfersFrom()
    {
        return $this->hasMany(CashTransfer::class, 'from_account_id', 'id_cash_account');
    }

    /** @return HasMany */
    public function transfersTo()
    {
        return $this->hasMany(CashTransfer::class, 'to_account_id', 'id_cash_account');
    }

    /** @return HasMany */
    public function openingBalances()
    {
        return $this->hasMany(CashAccountOpeningBalance::class, 'cash_account_id', 'id_cash_account');
    }

    /** @return HasMany */
    public function cashReceipts()
    {
        return $this->hasMany(CashReceipt::class, 'cash_account_id', 'id_cash_account');
    }
}
