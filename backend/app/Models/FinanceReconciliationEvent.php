<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceReconciliationEvent extends Model
{
    use HasFactory;

    protected $table = 'finance_reconciliation_events';

    protected $primaryKey = 'id_finance_reconciliation_event';

    protected $fillable = [
        'finance_reconciliation_id',
        'action',
        'from_status',
        'to_status',
        'reason',
        'metadata',
        'actor_id',
        'actor_name',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    /** @return BelongsTo */
    public function reconciliation(): BelongsTo
    {
        return $this->belongsTo(FinanceReconciliation::class, 'finance_reconciliation_id', 'id_finance_reconciliation');
    }
}
