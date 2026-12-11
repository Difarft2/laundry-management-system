<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Evidence attached to expired-funds refunds and the Owner verification
     * that must precede payment. All columns are nullable and additive.
     */
    public function up(): void
    {
        Schema::table('refunds', function (Blueprint $table): void {
            $table->string('evidence_type', 50)->nullable()->after('alasan');
            $table->string('evidence_reference', 100)->nullable()->after('evidence_type');
            $table->text('evidence_detail')->nullable()->after('evidence_reference');
            $table->decimal('verified_amount', 15, 2)->nullable()->after('evidence_detail');
            $table->timestamp('verified_at')->nullable()->after('verified_amount');
            $table->unsignedBigInteger('verified_by')->nullable()->after('verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table): void {
            $table->dropColumn([
                'verified_by',
                'verified_at',
                'verified_amount',
                'evidence_detail',
                'evidence_reference',
                'evidence_type',
            ]);
        });
    }
};
