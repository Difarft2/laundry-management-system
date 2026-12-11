<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashReceipt extends Model
{
    use HasFactory;

    protected $table = 'cash_receipts';

    protected $primaryKey = 'id_cash_receipt';

    protected $fillable = [
        'kode_receipt',
        'cash_account_id',
        'finance_category_id',
        'amount',
        'received_at',
        'source_type',
        'source_id',
        'reference',
        'idempotency_key',
        'description',
        'metadata',
        'actor_id',
        'actor_name',
        'status',
        'ledger_entry_id',
        'void_at',
        'void_by',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'received_at' => 'datetime',
            'void_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo */
    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'cash_account_id', 'id_cash_account');
    }

    /** @return BelongsTo */
    public function financeCategory(): BelongsTo
    {
        return $this->belongsTo(FinanceCategory::class, 'finance_category_id', 'id_finance_category');
    }
}
