<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Saldo awal gabungan (satu nilai untuk seluruh kas).
     *
     * Requirement tahap ini menetapkan hanya satu saldo awal gabungan,
     * bukan saldo awal per rekening/akun kas. Tabel terpisah dipakai agar
     * data historis `cash_account_opening_balances` tetap utuh dan tidak
     * diubah/dihapus otomatis.
     */
    public function up(): void
    {
        Schema::create('finance_opening_balances', function (Blueprint $table): void {
            $table->id('id_opening_balance');
            $table->decimal('amount', 15, 2);
            $table->date('effective_date');
            $table->string('status', 20)->default('active'); // active, corrected
            $table->unsignedBigInteger('superseded_by_id')->nullable();
            $table->unsignedBigInteger('corrected_from_id')->nullable();
            $table->text('reason')->nullable();
            $table->string('evidence_ref', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('created_by_name', 150)->nullable();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['status', 'effective_date'], 'finance_opening_balances_status_effective_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_opening_balances');
    }
};
