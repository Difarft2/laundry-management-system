<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSIONS = [
        'bi.finance.budget.view',
        'bi.finance.budget.manage',
        'bi.finance.target.view',
        'bi.finance.target.manage',
        'bi.finance.reconciliation.view',
        'bi.finance.reconciliation.manage',
        'bi.finance.expense_approval.view',
        'bi.finance.expense_approval.request',
        'bi.finance.expense_approval.decide',
    ];

    private const ADMIN_VIEW_PERMISSIONS = [
        'bi.finance.budget.view',
        'bi.finance.target.view',
        'bi.finance.reconciliation.view',
        'bi.finance.expense_approval.view',
        'bi.finance.expense_approval.request',
    ];

    public function up(): void
    {
        Schema::create('finance_budgets', function (Blueprint $table): void {
            $table->id('id_finance_budget');
            $table->string('period_month', 7); // YYYY-MM
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('category_name', 150);
            $table->decimal('amount', 15, 2);
            $table->decimal('warning_threshold_percent', 5, 2)->default(80);
            $table->string('status', 30)->default('active');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('created_by_name', 150)->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->string('updated_by_name', 150)->nullable();
            $table->timestamps();

            $table->unique(['period_month', 'category_id'], 'finance_budgets_period_category_unique');
            $table->index(['period_month', 'status']);
        });

        Schema::create('finance_budget_revisions', function (Blueprint $table): void {
            $table->id('id_finance_budget_revision');
            $table->unsignedBigInteger('finance_budget_id');
            $table->string('action', 30); // created/updated/deactivated
            $table->decimal('before_amount', 15, 2)->nullable();
            $table->decimal('after_amount', 15, 2)->nullable();
            $table->decimal('before_warning_threshold_percent', 5, 2)->nullable();
            $table->decimal('after_warning_threshold_percent', 5, 2)->nullable();
            $table->text('reason')->nullable();
            $table->json('before_snapshot')->nullable();
            $table->json('after_snapshot')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->foreign('finance_budget_id', 'finance_budget_revisions_budget_fk')->references('id_finance_budget')->on('finance_budgets')->cascadeOnDelete();
            $table->index(['finance_budget_id', 'occurred_at'], 'finance_budget_revisions_budget_occurred_idx');
        });

        Schema::create('finance_targets', function (Blueprint $table): void {
            $table->id('id_finance_target');
            $table->string('period_month', 7)->unique();
            $table->decimal('target_pendapatan_jasa', 15, 2)->default(0);
            $table->decimal('target_pendapatan_bersih', 15, 2)->default(0);
            $table->decimal('target_laba_bersih', 15, 2)->default(0);
            $table->string('status', 30)->default('active');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('created_by_name', 150)->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->string('updated_by_name', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('finance_target_revisions', function (Blueprint $table): void {
            $table->id('id_finance_target_revision');
            $table->unsignedBigInteger('finance_target_id');
            $table->string('action', 30);
            $table->json('before_snapshot')->nullable();
            $table->json('after_snapshot')->nullable();
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->foreign('finance_target_id', 'finance_target_revisions_target_fk')->references('id_finance_target')->on('finance_targets')->cascadeOnDelete();
            $table->index(['finance_target_id', 'occurred_at'], 'finance_target_revisions_target_occurred_idx');
        });

        Schema::create('finance_reconciliations', function (Blueprint $table): void {
            $table->id('id_finance_reconciliation');
            $table->unsignedBigInteger('cash_account_id')->nullable();
            $table->string('scope', 30); // cash_daily, bank_weekly, ewallet_weekly, overall_monthly, ad_hoc
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('system_balance', 15, 2);
            $table->decimal('actual_balance', 15, 2);
            $table->decimal('difference_amount', 15, 2);
            $table->string('status', 30)->default('open'); // open, investigated, resolved, acknowledged
            $table->text('reason')->nullable();
            $table->text('notes')->nullable();
            $table->string('evidence_ref', 255)->nullable();
            $table->string('correction_ref', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('created_by_name', 150)->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->string('resolved_by_name', 150)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['cash_account_id', 'period_start', 'period_end'], 'finance_reconciliations_account_period_idx');
            $table->index(['scope', 'status']);
        });

        Schema::create('finance_reconciliation_events', function (Blueprint $table): void {
            $table->id('id_finance_reconciliation_event');
            $table->unsignedBigInteger('finance_reconciliation_id');
            $table->string('action', 30);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->foreign('finance_reconciliation_id', 'finance_reconciliation_events_fk')->references('id_finance_reconciliation')->on('finance_reconciliations')->cascadeOnDelete();
        });

        Schema::create('finance_expense_approvals', function (Blueprint $table): void {
            $table->id('id_finance_expense_approval');
            $table->unsignedBigInteger('id_pengeluaran');
            $table->string('status', 30)->default('pending'); // pending, approved, rejected, revision_requested
            $table->decimal('amount', 15, 2);
            $table->string('category_name', 150)->nullable();
            $table->boolean('is_sensitive_category')->default(false);
            $table->decimal('threshold_amount', 15, 2)->nullable();
            $table->string('threshold_reason', 255)->nullable();
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->string('requested_by_name', 150)->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->string('decided_by_name', 150)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->string('evidence_ref', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique('id_pengeluaran', 'finance_expense_approvals_pengeluaran_unique');
            $table->index(['status', 'requested_at']);
        });

        Schema::create('finance_expense_approval_events', function (Blueprint $table): void {
            $table->id('id_finance_expense_approval_event');
            $table->unsignedBigInteger('finance_expense_approval_id');
            $table->string('action', 30);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->foreign('finance_expense_approval_id', 'finance_expense_approval_events_fk')->references('id_finance_expense_approval')->on('finance_expense_approvals')->cascadeOnDelete();
        });

        // Add approval tracking columns to pengeluaran (additive, no historical backfill)
        Schema::table('pengeluaran', function (Blueprint $table): void {
            if (!Schema::hasColumn('pengeluaran', 'approval_status')) {
                $table->string('approval_status', 30)->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('pengeluaran', 'approval_required')) {
                $table->boolean('approval_required')->default(false)->after('approval_status');
            }
            if (!Schema::hasColumn('pengeluaran', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approval_required');
            }
            if (!Schema::hasColumn('pengeluaran', 'approved_by')) {
                $table->unsignedBigInteger('approved_by')->nullable()->after('approved_at');
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (self::PERMISSIONS as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
        $owner = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner->givePermissionTo(self::PERMISSIONS);
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->givePermissionTo(self::ADMIN_VIEW_PERMISSIONS);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('pengeluaran', function (Blueprint $table): void {
            $cols = ['approval_status', 'approval_required', 'approved_at', 'approved_by'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('pengeluaran', $col)) $table->dropColumn($col);
            }
        });
        Schema::dropIfExists('finance_expense_approval_events');
        Schema::dropIfExists('finance_expense_approvals');
        Schema::dropIfExists('finance_reconciliation_events');
        Schema::dropIfExists('finance_reconciliations');
        Schema::dropIfExists('finance_target_revisions');
        Schema::dropIfExists('finance_targets');
        Schema::dropIfExists('finance_budget_revisions');
        Schema::dropIfExists('finance_budgets');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $owner = Role::where('name', 'owner')->where('guard_name', 'web')->first();
        $admin = Role::where('name', 'admin')->where('guard_name', 'web')->first();
        if ($owner) $owner->revokePermissionTo(self::PERMISSIONS);
        if ($admin) $admin->revokePermissionTo(self::ADMIN_VIEW_PERMISSIONS);
        foreach (self::PERMISSIONS as $name) {
            $p = Permission::where('name', $name)->where('guard_name', 'web')->first();
            if ($p && $p->roles()->count() === 0 && $p->users()->count() === 0) $p->delete();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
