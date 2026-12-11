<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Exact V1 enum definition of pembayaran.status_pembayaran. `down()`
     * restores this definition; the V2 value `kedaluwarsa` is added in `up()`.
     */
    private const STATUS_PEMBAYARAN_V1 = ['berhasil', 'menunggu', 'dibatalkan'];

    private const STATUS_PEMBAYARAN_V2 = ['berhasil', 'menunggu', 'dibatalkan', 'kedaluwarsa'];

    public function up(): void
    {
        $this->addColumns('pesanan', [
            'customer_id' => fn (Blueprint $table) => $table->unsignedBigInteger('customer_id')->nullable()->after('id_user'),
            'tipe_diskon' => fn (Blueprint $table) => $table->enum('tipe_diskon', ['persen', 'nominal'])->nullable()->after('diskon'),
            'nilai_diskon' => fn (Blueprint $table) => $table->decimal('nilai_diskon', 15, 2)->default(0)->after('tipe_diskon'),
            'sub_status' => fn (Blueprint $table) => $table->enum('sub_status', ['siap_diambil'])->nullable()->after('status_pesanan'),
            'provinsi_code' => fn (Blueprint $table) => $table->string('provinsi_code', 50)->nullable()->after('alamat'),
            'kota_kabupaten_code' => fn (Blueprint $table) => $table->string('kota_kabupaten_code', 50)->nullable()->after('provinsi_code'),
            'kecamatan_code' => fn (Blueprint $table) => $table->string('kecamatan_code', 50)->nullable()->after('kota_kabupaten_code'),
            'fulfillment_type' => fn (Blueprint $table) => $table->enum('fulfillment_type', ['delivery', 'dropoff', 'pickup_outlet'])->nullable(),
            'nama_penerima' => fn (Blueprint $table) => $table->string('nama_penerima', 150)->nullable(),
            'bukti_serah_terima' => fn (Blueprint $table) => $table->string('bukti_serah_terima', 255)->nullable(),
            'completed_at' => fn (Blueprint $table) => $table->timestamp('completed_at')->nullable(),
            'completed_by' => fn (Blueprint $table) => $table->unsignedBigInteger('completed_by')->nullable(),
            'void_at' => fn (Blueprint $table) => $table->timestamp('void_at')->nullable(),
            'void_by' => fn (Blueprint $table) => $table->unsignedBigInteger('void_by')->nullable(),
            'void_reason' => fn (Blueprint $table) => $table->text('void_reason')->nullable(),
            'deleted_at' => fn (Blueprint $table) => $table->softDeletes(),
        ]);
        $this->addForeignKeyIfMissing('pesanan', 'pesanan_customer_id_foreign', 'customer_id', 'customers', 'id_customer');
        $this->addIndexIfMissing('pesanan', 'pesanan_customer_id_index', ['customer_id']);
        $this->addIndexIfMissing('pesanan', 'pesanan_completed_at_index', ['completed_at']);

        $this->addColumns('detail_pesanan', [
            'alokasi_diskon' => fn (Blueprint $table) => $table->decimal('alokasi_diskon', 15, 2)->default(0)->after('subtotal'),
            'netto' => fn (Blueprint $table) => $table->decimal('netto', 15, 2)->default(0)->after('alokasi_diskon'),
        ]);

        $this->addColumns('pembayaran', [
            'kode_metode' => fn (Blueprint $table) => $table->string('kode_metode', 50)->nullable()->after('id_metode_pembayaran'),
            'id_percobaan' => fn (Blueprint $table) => $table->uuid('id_percobaan')->nullable()->unique()->after('idempotency_key'),
            'parent_attempt_id' => fn (Blueprint $table) => $table->unsignedBigInteger('parent_attempt_id')->nullable()->after('id_percobaan'),
            'attempt_no' => fn (Blueprint $table) => $table->unsignedInteger('attempt_no')->default(1)->after('parent_attempt_id'),
            'is_latest_attempt' => fn (Blueprint $table) => $table->boolean('is_latest_attempt')->default(false)->after('attempt_no'),
            'sumber' => fn (Blueprint $table) => $table->enum('sumber', ['v1', 'v2'])->default('v1')->after('is_latest_attempt'),
            'expires_at' => fn (Blueprint $table) => $table->timestamp('expires_at')->nullable(),
            'expired_at' => fn (Blueprint $table) => $table->timestamp('expired_at')->nullable(),
            'expired_by' => fn (Blueprint $table) => $table->unsignedBigInteger('expired_by')->nullable(),
            'verified_at' => fn (Blueprint $table) => $table->timestamp('verified_at')->nullable(),
            'verified_by' => fn (Blueprint $table) => $table->unsignedBigInteger('verified_by')->nullable(),
            'rejected_at' => fn (Blueprint $table) => $table->timestamp('rejected_at')->nullable(),
            'rejected_by' => fn (Blueprint $table) => $table->unsignedBigInteger('rejected_by')->nullable(),
            'rejection_reason' => fn (Blueprint $table) => $table->text('rejection_reason')->nullable(),
            'reopened_at' => fn (Blueprint $table) => $table->timestamp('reopened_at')->nullable(),
            'reopened_by' => fn (Blueprint $table) => $table->unsignedBigInteger('reopened_by')->nullable(),
            'reopen_reason' => fn (Blueprint $table) => $table->text('reopen_reason')->nullable(),
            'reopen_count' => fn (Blueprint $table) => $table->unsignedInteger('reopen_count')->default(0),
            'void_at' => fn (Blueprint $table) => $table->timestamp('void_at')->nullable(),
            'void_by' => fn (Blueprint $table) => $table->unsignedBigInteger('void_by')->nullable(),
            'void_reason' => fn (Blueprint $table) => $table->text('void_reason')->nullable(),
            'deleted_at' => fn (Blueprint $table) => $table->softDeletes(),
        ]);
        $this->addForeignKeyIfMissing('pembayaran', 'pembayaran_parent_attempt_id_foreign', 'parent_attempt_id', 'pembayaran', 'id_pembayaran');
        $this->addIndexIfMissing('pembayaran', 'pembayaran_id_pesanan_is_latest_attempt_index', ['id_pesanan', 'is_latest_attempt']);
        $this->addIndexIfMissing('pembayaran', 'pembayaran_status_pembayaran_expires_at_index', ['status_pembayaran', 'expires_at']);
        $this->setStatusPembayaran(self::STATUS_PEMBAYARAN_V2);

        $this->addColumns('pengeluaran', [
            // The V1 column `kategori` is deliberately absent: V2 adds
            // `kategori_id` alongside it and never replaces it.
            'kategori_id' => fn (Blueprint $table) => $table->unsignedBigInteger('kategori_id')->nullable()->after('kategori'),
            'source_type' => fn (Blueprint $table) => $table->string('source_type', 80)->nullable()->after('kategori_id'),
            'source_id' => fn (Blueprint $table) => $table->unsignedBigInteger('source_id')->nullable()->after('source_type'),
            'source_component' => fn (Blueprint $table) => $table->string('source_component', 80)->nullable()->after('source_id'),
            'is_automatic' => fn (Blueprint $table) => $table->boolean('is_automatic')->default(false)->after('source_component'),
            'status_pengeluaran' => fn (Blueprint $table) => $table->enum('status_pengeluaran', ['berlaku', 'dibatalkan'])->default('berlaku')->after('is_automatic'),
            'biaya_benar_dikeluarkan' => fn (Blueprint $table) => $table->boolean('biaya_benar_dikeluarkan')->default(false)->after('status_pengeluaran'),
            'tidak_dapat_dikembalikan' => fn (Blueprint $table) => $table->boolean('tidak_dapat_dikembalikan')->default(false)->after('biaya_benar_dikeluarkan'),
            'bukti_biaya' => fn (Blueprint $table) => $table->string('bukti_biaya', 255)->nullable()->after('tidak_dapat_dikembalikan'),
            'duplicate_key' => fn (Blueprint $table) => $table->string('duplicate_key', 255)->nullable()->after('bukti_biaya'),
            'status_changed_at' => fn (Blueprint $table) => $table->timestamp('status_changed_at')->nullable(),
            'status_changed_by' => fn (Blueprint $table) => $table->unsignedBigInteger('status_changed_by')->nullable(),
            'status_reason' => fn (Blueprint $table) => $table->text('status_reason')->nullable(),
            'void_at' => fn (Blueprint $table) => $table->timestamp('void_at')->nullable(),
            'void_by' => fn (Blueprint $table) => $table->unsignedBigInteger('void_by')->nullable(),
            'void_reason' => fn (Blueprint $table) => $table->text('void_reason')->nullable(),
            'deleted_at' => fn (Blueprint $table) => $table->softDeletes(),
        ]);
        $this->addForeignKeyIfMissing('pengeluaran', 'pengeluaran_kategori_id_foreign', 'kategori_id', 'expense_categories', 'id_kategori');
        $this->addUniqueIfMissing('pengeluaran', 'pengeluaran_duplicate_key_unique', ['duplicate_key']);
        $this->addIndexIfMissing('pengeluaran', 'pengeluaran_source_type_source_id_index', ['source_type', 'source_id']);
        $this->addIndexIfMissing('pengeluaran', 'pengeluaran_status_pengeluaran_index', ['status_pengeluaran']);

        $this->addColumns('antar_jemput', [
            'provinsi_code' => fn (Blueprint $table) => $table->string('provinsi_code', 50)->nullable()->after('alamat_tujuan'),
            'kota_kabupaten_code' => fn (Blueprint $table) => $table->string('kota_kabupaten_code', 50)->nullable()->after('provinsi_code'),
            'kecamatan_code' => fn (Blueprint $table) => $table->string('kecamatan_code', 50)->nullable()->after('kota_kabupaten_code'),
            'landing_reference' => fn (Blueprint $table) => $table->string('landing_reference', 100)->nullable()->after('sumber'),
            'biaya_aktual' => fn (Blueprint $table) => $table->decimal('biaya_aktual', 15, 2)->nullable()->after('jadwal'),
            'verified_at' => fn (Blueprint $table) => $table->timestamp('verified_at')->nullable(),
            'verified_by' => fn (Blueprint $table) => $table->unsignedBigInteger('verified_by')->nullable(),
            'void_at' => fn (Blueprint $table) => $table->timestamp('void_at')->nullable(),
            'void_by' => fn (Blueprint $table) => $table->unsignedBigInteger('void_by')->nullable(),
            'void_reason' => fn (Blueprint $table) => $table->text('void_reason')->nullable(),
            'deleted_at' => fn (Blueprint $table) => $table->softDeletes(),
        ]);
        $this->addIndexIfMissing('antar_jemput', 'antar_jemput_kecamatan_code_index', ['kecamatan_code']);

        $this->addColumns('users', [
            'deleted_at' => fn (Blueprint $table) => $table->softDeletes(),
        ]);
    }

    public function down(): void
    {
        // Restore the exact V1 enum + default while the column still exists.
        $this->setStatusPembayaran(self::STATUS_PEMBAYARAN_V1);

        // Drop FK/index objects before the columns they reference.
        $this->dropForeignKeyIfPresent('pesanan', 'pesanan_customer_id_foreign');
        $this->dropIndexIfPresent('pesanan', 'pesanan_completed_at_index');
        $this->dropIndexIfPresent('pesanan', 'pesanan_customer_id_index');

        $this->dropForeignKeyIfPresent('pembayaran', 'pembayaran_parent_attempt_id_foreign');
        $this->dropIndexIfPresent('pembayaran', 'pembayaran_status_pembayaran_expires_at_index');
        $this->dropIndexIfPresent('pembayaran', 'pembayaran_id_pesanan_is_latest_attempt_index');

        $this->dropForeignKeyIfPresent('pengeluaran', 'pengeluaran_kategori_id_foreign');
        $this->dropUniqueIfPresent('pengeluaran', 'pengeluaran_duplicate_key_unique');
        $this->dropIndexIfPresent('pengeluaran', 'pengeluaran_status_pengeluaran_index');
        $this->dropIndexIfPresent('pengeluaran', 'pengeluaran_source_type_source_id_index');

        $this->dropIndexIfPresent('antar_jemput', 'antar_jemput_kecamatan_code_index');

        // Only V2-owned columns are removed. `pengeluaran.kategori` and every
        // other pre-existing V1 column are never part of these lists.
        $this->dropColumnsIfPresent('antar_jemput', [
            'void_reason', 'void_by', 'void_at', 'verified_by', 'verified_at',
            'biaya_aktual', 'landing_reference', 'kecamatan_code',
            'kota_kabupaten_code', 'provinsi_code', 'deleted_at',
        ]);

        $this->dropColumnsIfPresent('pengeluaran', [
            'void_reason', 'void_by', 'void_at', 'status_reason',
            'status_changed_by', 'status_changed_at', 'bukti_biaya',
            'tidak_dapat_dikembalikan', 'biaya_benar_dikeluarkan',
            'status_pengeluaran', 'is_automatic', 'source_component',
            'source_id', 'source_type', 'kategori_id', 'deleted_at',
        ]);

        $this->dropColumnsIfPresent('pembayaran', [
            'void_reason', 'void_by', 'void_at', 'reopen_count', 'reopen_reason',
            'reopened_by', 'reopened_at', 'rejection_reason', 'rejected_by',
            'rejected_at', 'verified_by', 'verified_at', 'expired_by',
            'expired_at', 'expires_at', 'sumber', 'is_latest_attempt',
            'attempt_no', 'parent_attempt_id', 'id_percobaan', 'kode_metode',
            'deleted_at',
        ]);

        $this->dropColumnsIfPresent('detail_pesanan', ['netto', 'alokasi_diskon']);

        $this->dropColumnsIfPresent('pesanan', [
            'void_reason', 'void_by', 'void_at', 'completed_by', 'completed_at',
            'bukti_serah_terima', 'nama_penerima', 'fulfillment_type',
            'kecamatan_code', 'kota_kabupaten_code', 'provinsi_code',
            'sub_status', 'nilai_diskon', 'tipe_diskon', 'customer_id', 'deleted_at',
        ]);

        $this->dropColumnsIfPresent('users', ['deleted_at']);
    }

    /**
     * @param  array<string, callable(Blueprint): void>  $columns
     */
    private function addColumns(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table, $columns): void {
            foreach ($columns as $column => $definition) {
                if (! Schema::hasColumn($table, $column)) {
                    $definition($blueprint);
                }
            }
        });
    }

    /**
     * @param  list<string>  $columns
     */
    private function addIndexIfMissing(string $table, string $name, array $columns): void
    {
        if (Schema::hasTable($table) && ! Schema::hasIndex($table, $name)) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($columns, $name));
        }
    }

    /**
     * @param  list<string>  $columns
     */
    private function addUniqueIfMissing(string $table, string $name, array $columns): void
    {
        if (Schema::hasTable($table) && ! Schema::hasIndex($table, $name, 'unique')) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->unique($columns, $name));
        }
    }

    private function addForeignKeyIfMissing(string $table, string $name, string $column, string $referenceTable, string $referenceColumn): void
    {
        if (Schema::hasTable($table) && Schema::hasColumn($table, $column) && ! Schema::hasForeignKey($table, $name)) {
            Schema::table($table, function (Blueprint $blueprint) use ($name, $column, $referenceTable, $referenceColumn): void {
                $blueprint->foreign($column, $name)
                    ->references($referenceColumn)
                    ->on($referenceTable)
                    ->nullOnDelete();
            });
        }
    }

    private function dropIndexIfPresent(string $table, string $name): void
    {
        if (Schema::hasTable($table) && Schema::hasIndex($table, $name)) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
        }
    }

    private function dropUniqueIfPresent(string $table, string $name): void
    {
        if (Schema::hasTable($table) && Schema::hasIndex($table, $name, 'unique')) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropUnique($name));
        }
    }

    private function dropForeignKeyIfPresent(string $table, string $name): void
    {
        if (Schema::hasTable($table) && Schema::hasForeignKey($table, $name)) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropForeign($name));
        }
    }

    /**
     * @param  list<string>  $columns
     */
    private function dropColumnsIfPresent(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $existing = array_values(array_filter(
            $columns,
            fn (string $column): bool => Schema::hasColumn($table, $column),
        ));

        if ($existing !== []) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn($existing));
        }
    }

    /**
     * @param  list<string>  $values
     */
    private function setStatusPembayaran(array $values): void
    {
        if (! Schema::hasTable('pembayaran') || ! Schema::hasColumn('pembayaran', 'status_pembayaran')) {
            return;
        }

        Schema::table('pembayaran', function (Blueprint $table) use ($values): void {
            $table->enum('status_pembayaran', $values)->default('berhasil')->change();
        });
    }
};
