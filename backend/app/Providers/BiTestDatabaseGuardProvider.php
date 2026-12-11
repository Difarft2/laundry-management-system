<?php

namespace App\Providers;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class BiTestDatabaseGuardProvider extends ServiceProvider
{
    /**
     * Commands that can create, mutate, or seed schema/data.
     */
    private const PROTECTED_COMMANDS = [
        'db:seed',
        'db:wipe',
        'migrate',
        'migrate:fresh',
        'migrate:refresh',
        'migrate:reset',
        'migrate:rollback',
        'migrate:status',
        'phpunit',
        'test',
    ];

    private const TEST_CONNECTION = 'mysql';

    private const TEST_DATABASE = 'laundry_phase1_test';

    private const ENABLED_ENV = 'BI_DB_GUARD_ENABLED';

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        // Guard dapat dinonaktifkan melalui environment.
        // Default tetap aktif demi keamanan.
        $guardEnabled = filter_var(
            env(self::ENABLED_ENV, true),
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE
        );

        if ($guardEnabled === false) {
            Log::warning('bi.database_guard.disabled', [
                'environment' => $this->app->environment(),
            ]);

            return;
        }

        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            $command = (string) $event->command;

            if (! in_array($command, self::PROTECTED_COMMANDS, true)) {
                return;
            }

            // Validasi koneksi database yang diminta
            $requestedConnection = $event->input->hasOption('database')
                ? $event->input->getOption('database')
                : null;

            $connection = is_string($requestedConnection) && $requestedConnection !== ''
                ? $requestedConnection
                : (string) config('database.default');

            $database = (string) config(
                "database.connections.{$connection}.database"
            );

            // Jika bukan environment 'testing', TOLAK SELURUHNYA perintah destruktif
            // untuk mencegah kecelakaan pada database non-testing, terlepas dari environment atau force flag.
            if (! $this->app->environment('testing')) {
                throw new RuntimeException(
                    "BI database guard: Perintah destruktif '{$command}' DITOLAK KERAS "
                    ."karena APP_ENV bukan 'testing' (terdeteksi: {$this->app->environment()}). "
                    ."Operasi migrasi/fresh/wipe HANYA diizinkan pada environment 'testing' "
                    ."dan database 'laundry_phase1_test'."
                );
            }

            // Di environment 'testing', pastikan database yang digunakan adalah laundry_phase1_test
            if ($connection !== self::TEST_CONNECTION || $database !== self::TEST_DATABASE) {
                throw new RuntimeException(
                    "BI database guard: '{$command}' hanya boleh dijalankan "
                    ."pada mysql/laundry_phase1_test. "
                    ."Koneksi terdeteksi: {$connection}/{$database}."
                );
            }
        });
    }
}
