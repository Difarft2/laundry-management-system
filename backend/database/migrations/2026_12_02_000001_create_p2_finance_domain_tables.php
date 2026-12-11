<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_revenue_recognitions', function (Blueprint $table): void {
            $table->id('id_revenue_recognition');
            $table->unsignedBigInteger('id_pesanan');
            $table->dateTime('recognized_at');
            $table->date('period_date');
            $table->decimal('gross_amount', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('net_amount', 15, 2)->default(0);
            $table->string('status', 20)->default('posted'); // posted, void, reversed
            $table->string('source_type', 60)->default('order_completion');
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('idempotency_key', 120)->unique();
            $table->unsignedBigInteger('reversal_of_id')->nullable();
            $table->unsignedBigInteger('adjustment_id')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->timestamps();

            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan');
            $table->index(['id_pesanan', 'status']);
            $table->index(['period_date', 'status']);
            $table->index(['recognized_at', 'status']);
        });

        Schema::create('finance_customer_advances', function (Blueprint $table): void {
            $table->id('id_customer_advance');
            $table->unsignedBigInteger('id_pesanan')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('cash_receipt_id')->nullable();
            $table->unsignedBigInteger('id_pembayaran')->nullable();
            $table->string('source_type', 60)->default('cash_receipt');
            $table->unsignedBigInteger('source_id')->nullable();
            $table->decimal('amount_received', 15, 2);
            $table->decimal('amount_allocated', 15, 2)->default(0);
            $table->decimal('amount_refunded', 15, 2)->default(0);
            $table->decimal('amount_remaining', 15, 2)->default(0);
            $table->string('status', 20)->default('outstanding'); // outstanding, allocated, partially_allocated, refunded, void
            $table->dateTime('received_at');
            $table->dateTime('allocated_at')->nullable();
            $table->string('idempotency_key', 120)->unique();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->timestamps();

            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan');
            $table->foreign('cash_receipt_id')->references('id_cash_receipt')->on('cash_receipts');
            $table->index(['id_pesanan', 'status']);
            $table->index(['customer_id', 'status']);
            $table->index(['received_at', 'status']);
        });

        Schema::create('finance_refund_records', function (Blueprint $table): void {
            $table->id('id_finance_refund_record');
            $table->unsignedBigInteger('id_refund')->unique();
            $table->unsignedBigInteger('id_pesanan');
            $table->string('status', 30)->default('approved_unpaid'); // approved_unpaid, paid, void
            $table->decimal('amount', 15, 2);
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->unsignedBigInteger('cash_ledger_entry_id')->nullable();
            $table->string('revenue_deduction_idempotency_key', 120)->nullable()->unique();
            $table->string('cash_out_idempotency_key', 120)->nullable()->unique();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->timestamps();

            $table->foreign('id_refund')->references('id_refund')->on('refunds');
            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan');
            $table->foreign('cash_ledger_entry_id')->references('id_ledger_entry')->on('cash_ledger_entries');
            $table->index(['status', 'approved_at']);
            $table->index(['status', 'paid_at']);
        });

        Schema::create('finance_adjustments', function (Blueprint $table): void {
            $table->id('id_adjustment');
            $table->string('kode_adjustment', 40)->unique();
            $table->unsignedBigInteger('id_pesanan')->nullable();
            $table->string('source_type', 60)->default('order');
            $table->unsignedBigInteger('source_id')->nullable();
            $table->date('source_period_date')->nullable();
            $table->date('correction_period_date');
            $table->string('adjustment_type', 40); // revenue, receivable, expense, cash, other
            $table->string('field_name', 120)->nullable();
            $table->decimal('before_value', 15, 2)->default(0);
            $table->decimal('after_value', 15, 2)->default(0);
            $table->decimal('delta_value', 15, 2)->default(0);
            $table->boolean('affects_revenue')->default(false);
            $table->boolean('affects_receivable')->default(false);
            $table->boolean('affects_cash')->default(false);
            $table->text('reason');
            $table->string('status', 30)->default('submitted'); // submitted, approved, applied, rejected, void
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->string('submitted_by_name', 150)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->string('approved_by_name', 150)->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->unsignedBigInteger('applied_by')->nullable();
            $table->string('applied_by_name', 150)->nullable();
            $table->dateTime('applied_at')->nullable();
            $table->unsignedBigInteger('rejected_by')->nullable();
            $table->string('rejected_by_name', 150)->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('idempotency_key', 120)->nullable()->unique();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan');
            $table->index(['status', 'correction_period_date']);
            $table->index(['id_pesanan', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_adjustments');
        Schema::dropIfExists('finance_refund_records');
        Schema::dropIfExists('finance_customer_advances');
        Schema::dropIfExists('finance_revenue_recognitions');
    }
};
