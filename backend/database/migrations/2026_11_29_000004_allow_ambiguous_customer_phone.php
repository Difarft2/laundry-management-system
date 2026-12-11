<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const UNIQUE_INDEX = 'customers_no_hp_unique';

    private const PLAIN_INDEX = 'customers_no_hp_index';

    public function up(): void
    {
        if (! Schema::hasTable('customers')) {
            return;
        }

        // Drop whichever unique index actually protects no_hp; the name is
        // verified against the live schema before issuing the DDL.
        foreach ($this->noHpIndexes() as $index) {
            if ($index['unique']) {
                Schema::table('customers', fn (Blueprint $table) => $table->dropUnique($index['name']));
            }
        }

        if (! $this->hasPlainNoHpIndex()) {
            Schema::table('customers', fn (Blueprint $table) => $table->index('no_hp', self::PLAIN_INDEX));
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('customers')) {
            return;
        }

        // Only the index created by this migration is removed; a non-unique
        // index that existed beforehand is left alone.
        foreach ($this->noHpIndexes() as $index) {
            if (! $index['unique'] && $index['name'] === self::PLAIN_INDEX) {
                Schema::table('customers', fn (Blueprint $table) => $table->dropIndex($index['name']));
            }
        }

        if (! $this->hasUniqueNoHpIndex()) {
            Schema::table('customers', fn (Blueprint $table) => $table->unique('no_hp', self::UNIQUE_INDEX));
        }
    }

    /**
     * @return list<array{name: string, unique: bool, columns: list<string>}>
     */
    private function noHpIndexes(): array
    {
        return array_values(array_filter(
            Schema::getIndexes('customers'),
            fn (array $index): bool => $index['columns'] === ['no_hp'],
        ));
    }

    private function hasPlainNoHpIndex(): bool
    {
        foreach ($this->noHpIndexes() as $index) {
            if (! $index['unique']) {
                return true;
            }
        }

        return false;
    }

    private function hasUniqueNoHpIndex(): bool
    {
        foreach ($this->noHpIndexes() as $index) {
            if ($index['unique']) {
                return true;
            }
        }

        return false;
    }
};
