<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceExpenseApproval extends Model
{
    use HasFactory;

    protected $table = 'finance_expense_approvals';

    protected $primaryKey = 'id_finance_expense_approval';

    protected $fillable = [
        'id_pengeluaran',
        'status',
        'amount',
        'category_name',
        'is_sensitive_category',
        'threshold_amount',
        'threshold_reason',
        'requested_by',
        'requested_by_name',
        'requested_at',
        'decided_by',
        'decided_by_name',
        'decided_at',
        'decision_reason',
        'evidence_ref',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'threshold_amount' => 'decimal:2',
            'is_sensitive_category' => 'bool',
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo */
    public function pengeluaran(): BelongsTo
    {
        return $this->belongsTo(Pengeluaran::class, 'id_pengeluaran', 'id_pengeluaran');
    }

    /** @return HasMany */
    public function events()
    {
        return $this->hasMany(FinanceExpenseApprovalEvent::class, 'finance_expense_approval_id', 'id_finance_expense_approval');
    }
}
