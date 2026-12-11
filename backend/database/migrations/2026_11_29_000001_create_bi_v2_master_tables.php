<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->id('id_customer');
            $table->string('kode_customer', 50)->unique();
            $table->string('nama_customer', 150);
            $table->string('no_hp', 20)->unique();
            $table->text('alamat')->nullable();
            $table->string('provinsi_code', 50)->nullable();
            $table->string('kota_kabupaten_code', 50)->nullable();
            $table->string('kecamatan_code', 50)->nullable();
            $table->enum('status_validasi', ['aktif', 'perlu_ditinjau', 'ditolak'])->default('aktif');
            $table->enum('sumber', ['v2', 'mapping'])->default('v2');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('void_at')->nullable();
            $table->unsignedBigInteger('void_by')->nullable();
            $table->text('void_reason')->nullable();
            $table->timestamps();

            $table->index(['status_validasi', 'no_hp']);
            $table->index('kecamatan_code');
        });

        Schema::create('customer_mapping_reviews', function (Blueprint $table): void {
            $table->id('id_mapping_review');
            $table->unsignedBigInteger('id_pesanan')->nullable();
            $table->string('no_hp', 20);
            $table->string('nama_sumber', 150)->nullable();
            $table->unsignedBigInteger('candidate_customer_id')->nullable();
            $table->enum('status', ['perlu_ditinjau', 'disetujui', 'ditolak'])->default('perlu_ditinjau');
            $table->text('alasan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->foreign('candidate_customer_id')->references('id_customer')->on('customers')->nullOnDelete();
            $table->index(['status', 'no_hp']);
        });

        Schema::create('expense_categories', function (Blueprint $table): void {
            $table->id('id_kategori');
            $table->string('kode_kategori', 50)->unique();
            $table->string('nama_kategori', 100)->unique();
            $table->boolean('aktif')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('void_at')->nullable();
            $table->unsignedBigInteger('void_by')->nullable();
            $table->text('void_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('regions', function (Blueprint $table): void {
            $table->id('id_region');
            $table->string('code', 50)->unique();
            $table->string('nama', 150);
            $table->enum('level', ['provinsi', 'kota_kabupaten', 'kecamatan', 'desa']);
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('source', 100);
            $table->string('version', 50);
            $table->boolean('aktif')->default(true);
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();

            $table->foreign('parent_id')->references('id_region')->on('regions')->restrictOnDelete();
            $table->index(['level', 'parent_id']);
        });

        Schema::create('region_imports', function (Blueprint $table): void {
            $table->id('id_region_import');
            $table->string('source', 100);
            $table->string('version', 50);
            $table->unsignedBigInteger('imported_by')->nullable();
            $table->unsignedInteger('row_count')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['source', 'version']);
        });

        Schema::create('discount_allocations', function (Blueprint $table): void {
            $table->id('id_alokasi_diskon');
            $table->unsignedBigInteger('id_pesanan');
            $table->unsignedBigInteger('id_detail_pesanan');
            $table->decimal('nominal', 15, 2)->default(0);
            $table->timestamps();

            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan')->cascadeOnDelete();
            $table->foreign('id_detail_pesanan')->references('id_detail_pesanan')->on('detail_pesanan')->cascadeOnDelete();
            $table->unique(['id_pesanan', 'id_detail_pesanan'], 'discount_allocation_unique');
        });

        Schema::create('payment_attempt_events', function (Blueprint $table): void {
            $table->id('id_attempt_event');
            $table->unsignedBigInteger('id_pembayaran');
            $table->unsignedBigInteger('id_pesanan');
            $table->enum('action', [
                'created',
                'expired',
                'retried',
                'verified',
                'rejected',
                'reopened',
                'refunded',
                'voided',
            ]);
            $table->string('status_sebelumnya', 30)->nullable();
            $table->string('status_selanjutnya', 30)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->foreign('id_pembayaran')->references('id_pembayaran')->on('pembayaran')->cascadeOnDelete();
            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan')->cascadeOnDelete();
            $table->index(['id_pembayaran', 'occurred_at']);
        });

        Schema::create('refunds', function (Blueprint $table): void {
            $table->id('id_refund');
            $table->string('kode_refund', 50)->unique();
            $table->unsignedBigInteger('id_pesanan');
            $table->unsignedBigInteger('id_pembayaran')->nullable();
            $table->enum('jenis_refund', ['pembayaran', 'expired_funds'])->default('pembayaran');
            $table->decimal('nominal', 15, 2);
            $table->string('metode', 50);
            $table->enum('status', ['diajukan', 'disetujui', 'ditolak', 'dibayarkan', 'void'])->default('diajukan');
            $table->text('alasan');
            $table->string('reference_number', 100)->nullable();
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('rejected_by')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->unsignedBigInteger('paid_by')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('void_at')->nullable();
            $table->unsignedBigInteger('void_by')->nullable();
            $table->text('void_reason')->nullable();
            $table->timestamps();

            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan')->restrictOnDelete();
            $table->foreign('id_pembayaran')->references('id_pembayaran')->on('pembayaran')->nullOnDelete();
            $table->index(['status', 'paid_at']);
            $table->index('jenis_refund');
        });

        Schema::create('refund_events', function (Blueprint $table): void {
            $table->id('id_refund_event');
            $table->unsignedBigInteger('id_refund');
            $table->string('action', 50);
            $table->string('status_sebelumnya', 30)->nullable();
            $table->string('status_selanjutnya', 30)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->foreign('id_refund')->references('id_refund')->on('refunds')->cascadeOnDelete();
            $table->index(['id_refund', 'occurred_at']);
        });

        Schema::create('expense_status_histories', function (Blueprint $table): void {
            $table->id('id_expense_status_history');
            $table->unsignedBigInteger('id_pengeluaran');
            $table->string('status_sebelumnya', 30)->nullable();
            $table->string('status_selanjutnya', 30);
            $table->boolean('biaya_benar_dikeluarkan')->default(false);
            $table->boolean('tidak_dapat_dikembalikan')->default(false);
            $table->string('bukti_biaya', 255)->nullable();
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->foreign('id_pengeluaran')->references('id_pengeluaran')->on('pengeluaran')->cascadeOnDelete();
            $table->index(['id_pengeluaran', 'occurred_at']);
        });

        Schema::create('bi_audit_trails', function (Blueprint $table): void {
            $table->id('id_audit');
            $table->string('entity_type', 80);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('action', 80);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->text('reason')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['entity_type', 'entity_id']);
            $table->index('occurred_at');
        });

        Schema::create('payment_reconciliations', function (Blueprint $table): void {
            $table->id('id_rekonsiliasi');
            $table->unsignedBigInteger('id_pesanan')->unique();
            $table->decimal('total_harga', 15, 2);
            $table->decimal('total_applied', 15, 2)->default(0);
            $table->decimal('piutang', 15, 2)->default(0);
            $table->enum('status', ['seimbang', 'kurang', 'lebih'])->default('kurang');
            $table->timestamp('calculated_at');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_reconciliations');
        Schema::dropIfExists('bi_audit_trails');
        Schema::dropIfExists('expense_status_histories');
        Schema::dropIfExists('refund_events');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payment_attempt_events');
        Schema::dropIfExists('discount_allocations');
        Schema::dropIfExists('region_imports');
        Schema::dropIfExists('regions');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('customer_mapping_reviews');
        Schema::dropIfExists('customers');
    }
};
