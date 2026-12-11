<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengeluaran', function (Blueprint $table): void {
            if (! Schema::hasColumn('pengeluaran', 'payment_status')) {
                $table->string('payment_status', 30)->default('unverified_historical')->after('status_pengeluaran');
            }
            if (! Schema::hasColumn('pengeluaran', 'paid_amount')) {
                $table->decimal('paid_amount', 15, 2)->default(0)->after('payment_status');
            }
            if (! Schema::hasColumn('pengeluaran', 'paid_at')) {
                $table->dateTime('paid_at')->nullable()->after('paid_amount');
            }
            if (! Schema::hasColumn('pengeluaran', 'payment_verified')) {
                $table->boolean('payment_verified')->default(false)->after('paid_at');
            }
            if (! Schema::hasColumn('pengeluaran', 'payment_verified_at')) {
                $table->timestamp('payment_verified_at')->nullable()->after('payment_verified');
            }
            if (! Schema::hasColumn('pengeluaran', 'payment_verified_by')) {
                $table->unsignedBigInteger('payment_verified_by')->nullable()->after('payment_verified_at');
            }
            if (! Schema::hasColumn('pengeluaran', 'payment_evidence')) {
                $table->string('payment_evidence', 255)->nullable()->after('payment_verified_by');
            }
            if (! Schema::hasColumn('pengeluaran', 'payment_note')) {
                $table->text('payment_note')->nullable()->after('payment_evidence');
            }
            if (! Schema::hasColumn('pengeluaran', 'last_payment_at')) {
                $table->dateTime('last_payment_at')->nullable()->after('payment_note');
            }
        });

        Schema::table('pengeluaran', function (Blueprint $table): void {
            // Indexes added separately for idempotent migration safety.
            $table->index('payment_status', 'pengeluaran_payment_status_idx');
            $table->index('paid_at', 'pengeluaran_paid_at_idx');
        });

        Schema::create('expense_payments', function (Blueprint $table): void {
            $table->id('id_expense_payment');
            $table->unsignedBigInteger('id_pengeluaran');
            $table->unsignedBigInteger('cash_account_id')->nullable();
            $table->decimal('amount', 15, 2);
            $table->dateTime('paid_at');
            $table->string('payment_method', 60)->nullable();
            $table->string('reference', 120)->nullable();
            $table->string('evidence', 255)->nullable();
            $table->text('note')->nullable();
            $table->string('idempotency_key', 120)->nullable();
            $table->string('status', 20)->default('posted'); // posted, void
            $table->unsignedBigInteger('ledger_entry_id')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->timestamp('void_at')->nullable();
            $table->unsignedBigInteger('void_by')->nullable();
            $table->text('void_reason')->nullable();
            $table->timestamps();

            $table->foreign('id_pengeluaran')->references('id_pengeluaran')->on('pengeluaran');
            $table->foreign('cash_account_id')->references('id_cash_account')->on('cash_accounts');
            $table->foreign('ledger_entry_id')->references('id_ledger_entry')->on('cash_ledger_entries');
            $table->index(['id_pengeluaran', 'paid_at']);
            $table->index(['cash_account_id', 'paid_at']);
            $table->unique('idempotency_key', 'uq_expense_payments_idempotency_key');
        });

        // Existing rows remain distinguishable: no assumed paid_at/cash out.
        DB::table('pengeluaran')
            ->whereNull('payment_status')
            ->update(['payment_status' => 'unverified_historical', 'paid_amount' => 0, 'payment_verified' => false]);
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_payments');

        Schema::table('pengeluaran', function (Blueprint $table): void {
            $table->dropIndex('pengeluaran_payment_status_idx');
            $table->dropIndex('pengeluaran_paid_at_idx');
        });

        Schema::table('pengeluaran', function (Blueprint $table): void {
            $columns = [
                'payment_status', 'paid_amount', 'paid_at', 'payment_verified',
                'payment_verified_at', 'payment_verified_by', 'payment_evidence',
                'payment_note', 'last_payment_at',
            ];
            foreach ($columns as $column) {
                if (Schema::hasColumn('pengeluaran', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
