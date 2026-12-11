<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMN = 'id_waktu_layanan';

    private const FOREIGN_KEY = 'layanan_id_waktu_layanan_foreign';

    private const INDEX = 'layanan_id_waktu_layanan_index';

    /**
     * Add the optional service-time relation only when the V1 column is not
     * already present. No data is backfilled and no legacy mapping is
     * enforced: an existing value stays exactly as it is.
     */
    public function up(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('waktu_layanan')) {
            return;
        }

        if (Schema::hasColumn('layanan', self::COLUMN)) {
            // The historical adjustment migration made this column optional.
            // That migration was superseded, so restore its nullability here
            // without touching existing values or the V1 RESTRICT foreign key.
            if (! $this->columnIsNullable()) {
                Schema::table('layanan', function (Blueprint $table): void {
                    $table->unsignedBigInteger(self::COLUMN)->nullable()->change();
                });
            }

            return;
        }

        Schema::table('layanan', function (Blueprint $table): void {
            $table->unsignedBigInteger(self::COLUMN)->nullable()->after('id_layanan');

            if (! Schema::hasForeignKey('layanan', self::FOREIGN_KEY)) {
                $table->foreign(self::COLUMN, self::FOREIGN_KEY)
                    ->references('id_waktu_layanan')
                    ->on('waktu_layanan')
                    ->nullOnDelete();
            }

            if (! Schema::hasIndex('layanan', self::INDEX)) {
                $table->index(self::COLUMN, self::INDEX);
            }
        });
    }

    /**
     * Remove only the objects created above. The V1 `layanan.id_waktu_layanan`
     * column uses RESTRICT on delete, so its presence is the marker that this
     * migration did not create it. Nullability is intentionally not restored:
     * re-applying NOT NULL could reject historical rows and would be a
     * destructive rollback. Existing values are never modified.
     */
    public function down(): void
    {
        if (! Schema::hasTable('layanan') || ! $this->addedByThisMigration()) {
            return;
        }

        if (Schema::hasForeignKey('layanan', self::FOREIGN_KEY)) {
            Schema::table('layanan', fn (Blueprint $table) => $table->dropForeign(self::FOREIGN_KEY));
        }

        if (Schema::hasIndex('layanan', self::INDEX)) {
            Schema::table('layanan', fn (Blueprint $table) => $table->dropIndex(self::INDEX));
        }

        if (Schema::hasColumn('layanan', self::COLUMN)) {
            Schema::table('layanan', fn (Blueprint $table) => $table->dropColumn(self::COLUMN));
        }
    }

    private function addedByThisMigration(): bool
    {
        if (! Schema::hasColumn('layanan', self::COLUMN)) {
            return false;
        }

        foreach (Schema::getForeignKeys('layanan') as $foreignKey) {
            if ($foreignKey['columns'] === [self::COLUMN]
                && strtolower((string) $foreignKey['on_delete']) === 'set null') {
                return true;
            }
        }

        return false;
    }

    private function columnIsNullable(): bool
    {
        $column = DB::selectOne(
            'SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            ['layanan', self::COLUMN]
        );

        return $column !== null && strtoupper((string) $column->IS_NULLABLE) === 'YES';
    }
};
