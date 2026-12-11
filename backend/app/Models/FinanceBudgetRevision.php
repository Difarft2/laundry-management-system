<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceBudgetRevision extends Model
{
    use HasFactory;

    protected $table = 'finance_budget_revisions';

    protected $primaryKey = 'id_finance_budget_revision';

    protected $fillable = [
        'finance_budget_id',
        'action',
        'before_amount',
        'after_amount',
        'before_warning_threshold_percent',
        'after_warning_threshold_percent',
        'reason',
        'before_snapshot',
        'after_snapshot',
        'actor_id',
        'actor_name',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'before_amount' => 'decimal:2',
            'after_amount' => 'decimal:2',
            'before_snapshot' => 'array',
            'after_snapshot' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    /** @return BelongsTo */
    public function budget(): BelongsTo
    {
        return $this->belongsTo(FinanceBudget::class, 'finance_budget_id', 'id_finance_budget');
    }
}
