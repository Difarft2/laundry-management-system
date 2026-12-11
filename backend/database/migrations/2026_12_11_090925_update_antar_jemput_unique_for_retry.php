<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Goal: Allow retry after delivery failure (gagal status).
     * Current constraint UNIQUE(id_pesanan, jenis_antar_jemput) blocks retries.
     * New constraint: UNIQUE(id_pesanan, jenis_antar_jemput, status_antar_jemput)
     * allows multiple tasks with same (pesanan, jenis) but different statuses.
     */
    public function up(): void
    {
        Schema::table('antar_jemput', function (Blueprint $table) {
            // Drop foreign key on id_pesanan (required before dropping unique that shares column)
            $table->dropForeign(['id_pesanan']);
        });

        Schema::table('antar_jemput', function (Blueprint $table) {
            // Drop the old unique constraint
            $table->dropUnique('antar_jemput_pesanan_jenis_unique');
        });

        Schema::table('antar_jemput', function (Blueprint $table) {
            // Add back foreign key
            $table->foreign('id_pesanan')
                ->references('id_pesanan')
                ->on('pesanan')
                ->onDelete('cascade');
            
            // Add new unique that includes status for retry support
            $table->unique(
                ['id_pesanan', 'jenis_antar_jemput', 'status_antar_jemput'],
                'antar_jemput_pesanan_jenis_status_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('antar_jemput', function (Blueprint $table) {
            $table->dropUnique('antar_jemput_pesanan_jenis_status_unique');
            $table->dropForeign(['id_pesanan']);
        });

        Schema::table('antar_jemput', function (Blueprint $table) {
            $table->foreign('id_pesanan')
                ->references('id_pesanan')
                ->on('pesanan')
                ->onDelete('cascade');
            
            $table->unique(
                ['id_pesanan', 'jenis_antar_jemput'],
                'antar_jemput_pesanan_jenis_unique'
            );
        });
    }
};
