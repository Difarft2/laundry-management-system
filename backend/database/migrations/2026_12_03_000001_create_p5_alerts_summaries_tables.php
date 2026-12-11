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
        'bi.finance.alerts.view',
        'bi.finance.alerts.acknowledge',
        'bi.finance.alerts.dismiss',
        'bi.finance.alerts.configure',
        'bi.finance.summaries.view',
        'bi.finance.summaries.manage',
    ];

    // A8: Admin boleh melihat data yang setara laporan keuangan. Aksi manage/config/ack/dismiss tetap granular.
    private const ADMIN_VIEW_PERMISSIONS = [
        'bi.finance.alerts.view',
        'bi.finance.summaries.view',
    ];

    public function up(): void
    {
        Schema::create('finance_alert_rules', function (Blueprint $table): void {
            $table->id('id_finance_alert_rule');
            $table->string('rule_key', 80)->unique();
            $table->string('category', 50);
            $table->string('default_priority', 20)->default('medium');
            $table->boolean('is_enabled')->default(true);
            $table->json('config')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('created_by_name', 150)->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->string('updated_by_name', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('finance_alerts', function (Blueprint $table): void {
            $table->id('id_finance_alert');
            $table->unsignedBigInteger('rule_id')->nullable();
            $table->string('rule_key', 80);
            $table->string('category', 50);
            $table->string('priority', 20)->default('medium');
            $table->string('condition_status', 30)->default('active'); // active, acknowledged, resolved, dismissed
            $table->string('condition_state', 80);
            $table->string('condition_signature', 191)->nullable();
            $table->string('episode_group_key', 191);
            $table->unsignedBigInteger('previous_alert_id')->nullable();
            $table->unsignedBigInteger('root_alert_id')->nullable();
            // DB-compatible dedup guard: set only for active/acknowledged episodes; NULL otherwise.
            $table->string('active_dedup_key', 191)->nullable()->unique('finance_alerts_active_dedup_unique');
            $table->string('entity_type', 80)->nullable();
            $table->string('entity_id', 80)->nullable();
            $table->string('period_key', 80)->nullable();
            $table->string('title', 255);
            $table->text('message')->nullable();
            $table->string('action_owner_role', 50)->nullable();
            $table->unsignedBigInteger('action_owner_user_id')->nullable();
            $table->string('action_scope', 80)->nullable();
            $table->string('source_url', 500)->nullable();
            $table->json('current_values')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('detected_at')->nullable();
            $table->timestamp('last_observed_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('dismissed_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('created_by_name', 150)->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->string('updated_by_name', 150)->nullable();
            $table->timestamps();

            $table->foreign('rule_id', 'finance_alerts_rule_fk')->references('id_finance_alert_rule')->on('finance_alert_rules')->nullOnDelete();
            $table->foreign('previous_alert_id', 'finance_alerts_prev_fk')->references('id_finance_alert')->on('finance_alerts')->nullOnDelete();
            $table->foreign('root_alert_id', 'finance_alerts_root_fk')->references('id_finance_alert')->on('finance_alerts')->nullOnDelete();
            $table->index(['condition_status', 'priority', 'detected_at'], 'finance_alerts_status_priority_detected_idx');
            $table->index(['episode_group_key', 'detected_at'], 'finance_alerts_group_detected_idx');
            $table->index(['rule_key', 'entity_type', 'entity_id'], 'finance_alerts_rule_entity_idx');
            $table->index(['category', 'condition_status'], 'finance_alerts_category_status_idx');
        });

        Schema::create('finance_alert_events', function (Blueprint $table): void {
            $table->id('id_finance_alert_event');
            $table->unsignedBigInteger('finance_alert_id');
            $table->string('action', 50);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->string('from_condition_state', 80)->nullable();
            $table->string('to_condition_state', 80)->nullable();
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->foreign('finance_alert_id', 'finance_alert_events_alert_fk')->references('id_finance_alert')->on('finance_alerts')->cascadeOnDelete();
            $table->index(['finance_alert_id', 'occurred_at'], 'finance_alert_events_alert_occurred_idx');
        });

        Schema::create('finance_alert_reads', function (Blueprint $table): void {
            $table->id('id_finance_alert_read');
            $table->unsignedBigInteger('finance_alert_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('read_at');
            $table->string('read_channel', 30)->default('in_app');
            $table->timestamps();

            $table->foreign('finance_alert_id', 'finance_alert_reads_alert_fk')->references('id_finance_alert')->on('finance_alerts')->cascadeOnDelete();
            $table->unique(['finance_alert_id', 'user_id'], 'finance_alert_reads_alert_user_unique');
            $table->index(['user_id', 'read_at'], 'finance_alert_reads_user_read_idx');
        });

        Schema::create('finance_summary_windows', function (Blueprint $table): void {
            $table->id('id_finance_summary_window');
            $table->string('logical_window_identity', 191)->unique('finance_summary_windows_identity_unique');
            $table->string('summary_type', 30);
            $table->date('period_start');
            $table->date('period_end');
            $table->string('timezone', 64)->default('Asia/Jakarta');
            $table->string('schema_version', 40);
            $table->string('source_version', 40);
            $table->unsignedBigInteger('current_snapshot_id')->nullable();
            $table->unsignedInteger('current_snapshot_version')->nullable();
            $table->timestamps();

            $table->index(['summary_type', 'period_start', 'period_end'], 'finance_summary_windows_period_idx');
        });

        Schema::create('finance_summary_runs', function (Blueprint $table): void {
            $table->id('id_finance_summary_run');
            $table->unsignedBigInteger('window_id')->nullable();
            $table->string('logical_window_identity', 191);
            $table->string('summary_type', 30);
            $table->date('period_start');
            $table->date('period_end');
            $table->string('timezone', 64)->default('Asia/Jakarta');
            $table->string('schema_version', 40);
            $table->string('source_version', 40);
            $table->string('trigger_type', 30); // scheduled, catch_up, manual_generate, regenerate
            $table->string('status', 40)->default('queued');
            $table->unsignedBigInteger('snapshot_id')->nullable();
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->string('requested_by_name', 150)->nullable();
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->foreign('window_id', 'finance_summary_runs_window_fk')->references('id_finance_summary_window')->on('finance_summary_windows')->nullOnDelete();
            $table->index(['status', 'created_at'], 'finance_summary_runs_status_created_idx');
            $table->index(['logical_window_identity', 'created_at'], 'finance_summary_runs_identity_created_idx');
        });

        Schema::create('finance_summary_snapshots', function (Blueprint $table): void {
            $table->id('id_finance_summary_snapshot');
            $table->unsignedBigInteger('run_id')->nullable();
            $table->unsignedBigInteger('window_id');
            $table->string('logical_window_identity', 191);
            $table->string('summary_type', 30);
            $table->date('period_start');
            $table->date('period_end');
            $table->string('timezone', 64)->default('Asia/Jakarta');
            $table->string('schema_version', 40);
            $table->string('source_version', 40);
            $table->unsignedInteger('snapshot_version');
            $table->boolean('is_current')->default(false);
            $table->unsignedBigInteger('supersedes_snapshot_id')->nullable();
            $table->string('trigger_type', 30);
            $table->string('status', 40)->default('completed');
            $table->json('payload');
            $table->string('checksum', 128);
            $table->json('source_refs')->nullable();
            $table->json('data_quality')->nullable();
            $table->unsignedBigInteger('generated_by')->nullable();
            $table->string('generated_by_name', 150)->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->foreign('run_id', 'finance_summary_snapshots_run_fk')->references('id_finance_summary_run')->on('finance_summary_runs')->nullOnDelete();
            $table->foreign('window_id', 'finance_summary_snapshots_window_fk')->references('id_finance_summary_window')->on('finance_summary_windows')->cascadeOnDelete();
            $table->foreign('supersedes_snapshot_id', 'finance_summary_snapshots_supersedes_fk')->references('id_finance_summary_snapshot')->on('finance_summary_snapshots')->nullOnDelete();
            $table->unique(['logical_window_identity', 'snapshot_version'], 'finance_summary_snapshots_identity_version_unique');
            $table->index(['summary_type', 'period_start', 'period_end'], 'finance_summary_snapshots_period_idx');
            $table->index(['supersedes_snapshot_id'], 'finance_summary_snapshots_supersedes_idx');
        });

        // Current snapshot pointer FK added after snapshots table exists.
        Schema::table('finance_summary_windows', function (Blueprint $table): void {
            $table->foreign('current_snapshot_id', 'finance_summary_windows_current_snapshot_fk')
                ->references('id_finance_summary_snapshot')->on('finance_summary_snapshots')->nullOnDelete();
        });
        Schema::table('finance_summary_runs', function (Blueprint $table): void {
            $table->foreign('snapshot_id', 'finance_summary_runs_snapshot_fk')
                ->references('id_finance_summary_snapshot')->on('finance_summary_snapshots')->nullOnDelete();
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
        Schema::table('finance_summary_runs', function (Blueprint $table): void {
            $table->dropForeign('finance_summary_runs_snapshot_fk');
        });
        Schema::table('finance_summary_windows', function (Blueprint $table): void {
            $table->dropForeign('finance_summary_windows_current_snapshot_fk');
        });
        Schema::dropIfExists('finance_summary_snapshots');
        Schema::dropIfExists('finance_summary_runs');
        Schema::dropIfExists('finance_summary_windows');
        Schema::dropIfExists('finance_alert_reads');
        Schema::dropIfExists('finance_alert_events');
        Schema::dropIfExists('finance_alerts');
        Schema::dropIfExists('finance_alert_rules');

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
