<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefundEvent extends Model
{
    use HasFactory;

    protected $table = 'refund_events';

    protected $primaryKey = 'id_refund_event';

    protected $fillable = [
        'id_refund',
        'action',
        'status_sebelumnya',
        'status_selanjutnya',
        'actor_id',
        'actor_name',
        'reason',
        'metadata',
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
    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class, 'id_refund', 'id_refund');
    }
}
