<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * V2 order estimates use hour-based columns. The original V1 migration
     * created `estimasi_hari` (unsignedSmallInteger, NOT NULL, no default);
     * the deleted historical migration replaced it with hour columns. Both
     * `up()` and `down()` restore that V1 column when it is missing, so this
     * migration works on fresh installs and on partially migrated databases.
     * The hour columns stay nullable in both directions.
     */
    public function up(): void
    {
        if (! Schema::hasTable('waktu_layanan')) {
            return;
        }

        $this->restoreEstimasiHari();
        $this->addHourColumnsIfMissing();
    }

    public function down(): void
    {
        if (! Schema::hasTable('waktu_layanan')) {
            return;
        }

        // Restore first: the original value is derived from the hour columns
        // while they are still available.
        $this->restoreEstimasiHari();
        $this->dropHourColumnsIfPresent();
    }

    private function addHourColumnsIfMissing(): void
    {
        Schema::table('waktu_layanan', function (Blueprint $table): void {
            if (! Schema::hasColumn('waktu_layanan', 'estimasi_min_jam')) {
                $table->unsignedSmallInteger('estimasi_min_jam')->nullable()->after('estimasi_hari');
            }

            if (! Schema::hasColumn('waktu_layanan', 'estimasi_max_jam')) {
                $table->unsignedSmallInteger('estimasi_max_jam')->nullable()->after('estimasi_min_jam');
            }
        });
    }

    private function dropHourColumnsIfPresent(): void
    {
        Schema::table('waktu_layanan', function (Blueprint $table): void {
            if (Schema::hasColumn('waktu_layanan', 'estimasi_max_jam')) {
                $table->dropColumn('estimasi_max_jam');
            }

            if (Schema::hasColumn('waktu_layanan', 'estimasi_min_jam')) {
                $table->dropColumn('estimasi_min_jam');
            }
        });
    }

    /**
     * Re-create the exact V1 definition of `estimasi_hari` if a historical
     * migration removed it. MySQL cannot add a NOT NULL column without a
     * default to a populated table, so existing rows are filled from the
     * hour estimate (minimum one day) before the NOT NULL constraint is
     * restored. No default is left on the column.
     */
    private function restoreEstimasiHari(): void
    {
        if (! Schema::hasColumn('waktu_layanan', 'estimasi_hari')) {
            Schema::table('waktu_layanan', function (Blueprint $table): void {
                $table->unsignedSmallInteger('estimasi_hari')->nullable()->after('nama_waktu');
            });
        }

        $columns = ['id_waktu_layanan'];
        if (Schema::hasColumn('waktu_layanan', 'estimasi_max_jam')) {
            $columns[] = 'estimasi_max_jam';
        }

        // `waktu_layanan` uses `id_waktu_layanan` as its primary key, so
        // chunkById() (which assumes `id`) cannot be used here. chunk() with an
        // explicit order also tolerates a partially applied migration where
        // the column already exists but is still nullable.
        DB::table('waktu_layanan')
            ->select($columns)
            ->whereNull('estimasi_hari')
            ->orderBy('id_waktu_layanan')
            ->chunk(200, static function ($rows): void {
                foreach ($rows as $row) {
                    $maxHours = (int) ($row->estimasi_max_jam ?? 0);
                    $hari = $maxHours > 0 ? (int) ceil($maxHours / 24) : 1;

                    DB::table('waktu_layanan')
                        ->where('id_waktu_layanan', $row->id_waktu_layanan)
                        ->update(['estimasi_hari' => max(1, $hari)]);
                }
            });

        Schema::table('waktu_layanan', function (Blueprint $table): void {
            $table->unsignedSmallInteger('estimasi_hari')->nullable(false)->after('nama_waktu')->change();
        });
    }
};
