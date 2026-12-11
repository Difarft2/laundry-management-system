<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * FinanceTarget is retired as an active application feature,
 * but its permissions and historical grants are preserved as data.
 *
 * This migration is now a no-op to comply with the requirement
 * of preserving all `bi.*` permission records and their grants.
 */
return new class extends Migration
{
    /** @var list<string> */
    private const RETIRED = [
        'bi.finance.target.view',
        'bi.finance.target.manage',
    ];

    public function up(): void
    {
        // No-op: Preserve all bi.* permission records and historical grants.
        // The application layer (AdminManageablePermissions) handles the isolation.
    }

    public function down(): void
    {
        // No-op.
    }
};
