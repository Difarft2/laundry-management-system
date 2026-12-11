<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_accounts', function (Blueprint $table): void {
            $table->id('id_cash_account');
            $table->string('kode_akun', 30)->unique();
            $table->string('nama_akun', 120);
            $table->string('tipe_akun', 30); // tunai, bank, e_wallet, other
            $table->text('deskripsi')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'tipe_akun']);
            $table->index('nama_akun');
        });

        Schema::create('cash_account_opening_balances', function (Blueprint $table): void {
            $table->id('id_opening_balance');
            $table->unsignedBigInteger('cash_account_id');
            $table->decimal('amount', 15, 2);
            $table->date('effective_date');
            $table->string('status', 20)->default('active'); // active, corrected, void
            $table->unsignedBigInteger('superseded_by_id')->nullable();
            $table->unsignedBigInteger('corrected_from_id')->nullable();
            $table->text('reason')->nullable();
            $table->string('evidence_ref', 255)->nullable();
            $table->unsignedBigInteger('created_by');
            $table->string('created_by_name', 150)->nullable();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->foreign('cash_account_id')->references('id_cash_account')->on('cash_accounts');
            $table->index(['cash_account_id', 'status']);
            $table->index('effective_date');
        });

        Schema::create('finance_categories', function (Blueprint $table): void {
            $table->id('id_finance_category');
            $table->string('kode_kategori', 30)->unique();
            $table->string('nama_kategori', 120);
            $table->string('jenis', 30); // cash_in, cash_out
            $table->string('sumber', 30)->default('manual'); // system, manual
            $table->boolean('is_active')->default(true);
            $table->boolean('is_locked')->default(false);
            $table->text('deskripsi')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['jenis', 'is_active']);
        });

        Schema::create('cash_ledger_entries', function (Blueprint $table): void {
            $table->id('id_ledger_entry');
            $table->unsignedBigInteger('cash_account_id');
            $table->string('direction', 10); // in, out
            $table->string('entry_type', 30); // external_in, external_out, transfer_in, transfer_out
            $table->string('source_type', 60);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('source_ref', 120)->nullable();
            $table->decimal('amount', 15, 2);
            $table->dateTime('occurred_at');
            $table->unsignedBigInteger('finance_category_id')->nullable();
            $table->unsignedBigInteger('counterparty_account_id')->nullable();
            $table->unsignedBigInteger('transfer_id')->nullable();
            $table->string('idempotency_key', 120)->nullable();
            $table->text('description')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->string('status', 20)->default('posted'); // posted, void
            $table->timestamp('void_at')->nullable();
            $table->unsignedBigInteger('void_by')->nullable();
            $table->text('void_reason')->nullable();
            $table->timestamps();

            $table->foreign('cash_account_id')->references('id_cash_account')->on('cash_accounts');
            $table->foreign('finance_category_id')->references('id_finance_category')->on('finance_categories');
            $table->index(['cash_account_id', 'occurred_at']);
            $table->index(['source_type', 'source_id']);
            $table->index(['entry_type', 'status']);
            $table->index('transfer_id');
            $table->unique('idempotency_key', 'uq_cash_ledger_idempotency_key');
        });

        Schema::create('cash_transfers', function (Blueprint $table): void {
            $table->id('id_transfer');
            $table->string('kode_transfer', 40)->unique();
            $table->unsignedBigInteger('from_account_id');
            $table->unsignedBigInteger('to_account_id');
            $table->decimal('amount', 15, 2);
            $table->dateTime('occurred_at');
            $table->text('description')->nullable();
            $table->string('reference', 120)->nullable();
            $table->string('idempotency_key', 120)->nullable();
            $table->string('status', 20)->default('posted'); // posted, void
            $table->unsignedBigInteger('out_ledger_entry_id')->nullable();
            $table->unsignedBigInteger('in_ledger_entry_id')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->timestamp('void_at')->nullable();
            $table->unsignedBigInteger('void_by')->nullable();
            $table->text('void_reason')->nullable();
            $table->timestamps();

            $table->foreign('from_account_id')->references('id_cash_account')->on('cash_accounts');
            $table->foreign('to_account_id')->references('id_cash_account')->on('cash_accounts');
            $table->index(['from_account_id', 'occurred_at']);
            $table->index(['to_account_id', 'occurred_at']);
            $table->unique('idempotency_key', 'uq_cash_transfers_idempotency_key');
        });

        Schema::table('cash_ledger_entries', function (Blueprint $table): void {
            $table->foreign('transfer_id')->references('id_transfer')->on('cash_transfers');
        });

        Schema::create('cash_receipts', function (Blueprint $table): void {
            $table->id('id_cash_receipt');
            $table->string('kode_receipt', 40)->unique();
            $table->unsignedBigInteger('cash_account_id');
            $table->unsignedBigInteger('finance_category_id');
            $table->decimal('amount', 15, 2);
            $table->dateTime('received_at');
            $table->string('source_type', 60)->default('manual');
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('reference', 120)->nullable();
            $table->string('idempotency_key', 120)->nullable();
            $table->text('description')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->string('status', 20)->default('posted'); // posted, void
            $table->unsignedBigInteger('ledger_entry_id')->nullable();
            $table->timestamp('void_at')->nullable();
            $table->unsignedBigInteger('void_by')->nullable();
            $table->text('void_reason')->nullable();
            $table->timestamps();

            $table->foreign('cash_account_id')->references('id_cash_account')->on('cash_accounts');
            $table->foreign('finance_category_id')->references('id_finance_category')->on('finance_categories');
            $table->foreign('ledger_entry_id')->references('id_ledger_entry')->on('cash_ledger_entries');
            $table->index(['cash_account_id', 'received_at']);
            $table->index(['finance_category_id', 'received_at']);
            $table->index(['source_type', 'source_id']);
            $table->unique('idempotency_key', 'uq_cash_receipts_idempotency_key');
        });

        $now = now();
        // Default cash accounts (dynamic system - can be extended by Owner).
        DB::table('cash_accounts')->insert([
            ['kode_akun' => 'CASH-TUNAI', 'nama_akun' => 'Tunai', 'tipe_akun' => 'tunai', 'deskripsi' => 'Kas tunai default', 'is_default' => true, 'is_active' => true, 'metadata' => null, 'created_by' => null, 'updated_by' => null, 'created_at' => $now, 'updated_at' => $now],
            ['kode_akun' => 'CASH-BANK', 'nama_akun' => 'Rekening Bank', 'tipe_akun' => 'bank', 'deskripsi' => 'Rekening bank default', 'is_default' => true, 'is_active' => true, 'metadata' => null, 'created_by' => null, 'updated_by' => null, 'created_at' => $now, 'updated_at' => $now],
            ['kode_akun' => 'CASH-EWALLET', 'nama_akun' => 'E-wallet', 'tipe_akun' => 'e_wallet', 'deskripsi' => 'E-wallet default', 'is_default' => true, 'is_active' => true, 'metadata' => null, 'created_by' => null, 'updated_by' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Phase 1 cash-in categories (OQ-04/FD-04 separation).
        DB::table('finance_categories')->insert([
            ['kode_kategori' => 'CIN-PAYMENT', 'nama_kategori' => 'Pembayaran Pelanggan', 'jenis' => 'cash_in', 'sumber' => 'system', 'is_active' => true, 'is_locked' => true, 'deskripsi' => 'Pembayaran pelanggan untuk pesanan.', 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
            ['kode_kategori' => 'CIN-DP', 'nama_kategori' => 'Uang Muka Pelanggan', 'jenis' => 'cash_in', 'sumber' => 'system', 'is_active' => true, 'is_locked' => true, 'deskripsi' => 'Uang muka pelanggan; bukan pendapatan jasa sebelum pesanan selesai.', 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
            ['kode_kategori' => 'CIN-CAPITAL', 'nama_kategori' => 'Modal Owner', 'jenis' => 'cash_in', 'sumber' => 'system', 'is_active' => true, 'is_locked' => true, 'deskripsi' => 'Setoran modal Owner; bukan pendapatan jasa/laba rugi.', 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
            ['kode_kategori' => 'CIN-LOAN', 'nama_kategori' => 'Pinjaman', 'jenis' => 'cash_in', 'sumber' => 'system', 'is_active' => true, 'is_locked' => true, 'deskripsi' => 'Penerimaan pinjaman; bukan pendapatan jasa/laba rugi.', 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
            ['kode_kategori' => 'CIN-OTHER', 'nama_kategori' => 'Penerimaan Lainnya', 'jenis' => 'cash_in', 'sumber' => 'system', 'is_active' => true, 'is_locked' => false, 'deskripsi' => 'Penerimaan kas lain yang bukan pendapatan jasa.', 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::table('cash_ledger_entries', function (Blueprint $table): void {
            $table->dropForeign(['transfer_id']);
        });
        Schema::dropIfExists('cash_receipts');
        Schema::dropIfExists('cash_transfers');
        Schema::dropIfExists('cash_ledger_entries');
        Schema::dropIfExists('finance_categories');
        Schema::dropIfExists('cash_account_opening_balances');
        Schema::dropIfExists('cash_accounts');
    }
};
