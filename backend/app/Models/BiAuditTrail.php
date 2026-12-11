<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiAuditTrail extends Model
{
    protected $table = 'bi_audit_trails';

    protected $primaryKey = 'id_audit';

    protected $fillable = [
        'entity_type',
        'entity_id',
        'action',
        'actor_id',
        'actor_name',
        'reason',
        'before',
        'after',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
