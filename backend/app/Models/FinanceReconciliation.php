<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceReconciliation extends Model
{
    use HasFactory;

    protected $table = 'finance_reconciliations';

    protected $primaryKey = 'id_finance_reconciliation';

    protected $fillable = [
        'cash_account_id',
        'scope',
        'period_start',
        'period_end',
        'system_balance',
        'actual_balance',
        'difference_amount',
        'status',
        'reason',
        'notes',
        'evidence_ref',
        'correction_ref',
        'created_by',
        'created_by_name',
        'resolved_by',
        'resolved_by_name',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'system_balance' => 'decimal:2',
            'actual_balance' => 'decimal:2',
            'difference_amount' => 'decimal:2',
            'resolved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo */
    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'cash_account_id', 'id_cash_account');
    }

    /** @return HasMany */
    public function events()
    {
        return $this->hasMany(FinanceReconciliationEvent::class, 'finance_reconciliation_id', 'id_finance_reconciliation');
    }
}
