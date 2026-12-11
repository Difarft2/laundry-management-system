<?php

namespace App\Services\Administration;

use App\Models\BiAuditTrail;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

final class AuditTrailService
{
    /**
     * Write-only audit service for administration changes. Passwords, tokens,
     * and other authentication secrets must never be passed to this method.
     *
     * @param array<string, mixed>|null $before
     * @param array<string, mixed>|null $after
     */
    public function record(
        ?Authenticatable $actor,
        string $entityType,
        int|string|null $entityId,
        string $action,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
    ): void {
        BiAuditTrail::query()->create([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'actor_id' => $actor?->getAuthIdentifier(),
            'actor_name' => $actor instanceof User ? $actor->name : null,
            'reason' => $reason,
            'before' => $before,
            'after' => $after,
            'occurred_at' => now(),
        ]);
    }
}
