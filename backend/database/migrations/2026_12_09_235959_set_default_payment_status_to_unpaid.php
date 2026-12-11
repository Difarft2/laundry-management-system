<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Alter default to 'unpaid' so new rows don't get 'unverified_historical'.
        // Existing rows with NULL status remain NULL (or already backfilled by previous migration).
        Schema::table('pengeluaran', function (Blueprint $table) {
            $table->string('payment_status', 30)->default('unpaid')->change();
        });
    }

    public function down(): void
    {
        Schema::table('pengeluaran', function (Blueprint $table) {
            $table->string('payment_status', 30)->default('unverified_historical')->change();
        });
    }
};