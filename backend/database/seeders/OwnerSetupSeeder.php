<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
// use Illuminate\Support\Str;

/**
 * Akun Owner pertama untuk instalasi produksi / baru.
 *
 * Tujuan:
 * - Membuat tepat satu akun Owner berdasarkan input pengguna.
 * - Tidak pernah menimpa password, role, atau data akun yang sudah ada.
 * - Tidak menampilkan atau mencatat password di console/log.
 *
 * Password ditulis ke stdio (tidak melalui stdout verbose/log), bukan ke file
 * konfigurasi. Pakai `php artisan db:seed --class=OwnerSetupSeeder` di lingkungan
 * yang sudah punya migration dan tanpa akun Owner aktif.
 *
 * Jalankan interaktif (SSH terminal / Docker -it):
 *   php artisan db:seed --class=OwnerSetupSeeder
 */
class OwnerSetupSeeder extends Seeder
{
    public function run(): void
    {
        if ($this->existingOwnerCount() > 0) {
            $this->warn('Akun Owner aktif/terdaftar sudah ada. Seeder dibatalkan tanpa perubahan.');

            return;
        }

        $this->guardNonInteractive();

        $name = $this->readNonEmpty('Nama Owner: ');
        $email = $this->normalizeEmail(
            $this->readNonEmpty('Email Owner: '),
        );
        $phone = $this->readOptional('Nomor HP Owner (kosongkan jika tidak ada): ');
        $password = $this->readPassword();
        $passwordConfirmation = $this->readPassword('Ulangi password: ');

        if (! hash_equals($password, $passwordConfirmation)) {
            $this->error('Password dan konfirmasi password tidak sama. Seeder dibatalkan tanpa perubahan.');

            return;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('Email sudah terdaftar. Seeder dibatalkan tanpa perubahan.');

            return;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'no_hp' => $phone,
            'password' => $password,
            'status' => 'active',
        ]);

        $user->syncRoles(['owner']);

        $this->info('Akun Owner pertama berhasil dibuat: '.$email);
        $this->line('Password tidak ditampilkan dan tidak disimpan di log.');
    }

    /**
     * Output helper yang aman dipanggil dari Seeder (bukan Command).
    * `db:seed` menyiapkan Command sehingga `$this->command` tersedia;
     * fallback ke stdout jika tidak ada agar tidak fatal di test.
     */
    private function line(string $message, string $style = 'info'): void
    {
        if (! isset($this->command)) {
            // Non-interactive fallback: tulis ke stderr tanpa pewarnaan.
            fwrite(STDERR, $message.PHP_EOL);

            return;
        }

        $method = match ($style) {
            'warn' => 'warn',
            'error' => 'error',
            'info' => 'info',
            default => 'line',
        };

        $this->command->{$method}($message);
    }

    private function warn(string $message): void
    {
        $this->line($message, 'warn');
    }

    private function error(string $message): void
    {
        $this->line($message, 'error');
    }

    private function info(string $message): void
    {
        $this->line($message, 'info');
    }

    private function guardNonInteractive(): void
    {
        if (function_exists('stream_isatty') && stream_isatty(STDIN)) {
            return;
        }

        // Non-interactive: refuse. Password tidak boleh lewat argumen/env.
        $this->error('OwnerSetupSeeder harus dijalankan interaktif (mis. via SSH terminal). '
            .'Password tidak boleh ditulis sebagai argument atau env.');
        $this->fail();
    }

    private function fail(): never
    {
        throw new \RuntimeException('OwnerSetupSeeder dibatalkan.');
    }

    private function readNonEmpty(string $prompt): string
    {
        do {
            $value = trim((string) $this->command->ask($prompt, ''));

            if ($value === '') {
                $this->line('Nilai tidak boleh kosong.');
            }
        } while ($value === '');

        return $value;
    }

    private function readOptional(string $prompt): ?string
    {
        $value = trim((string) $this->command->ask($prompt, ''));

        return $value === '' ? null : $value;
    }

    private function normalizeEmail(string $email): string
    {
        $normalized = mb_strtolower(trim($email));

        if (! filter_var($normalized, FILTER_VALIDATE_EMAIL)) {
            $this->error('Format email tidak valid. Seeder dibatalkan tanpa perubahan.');
            $this->fail();
        }

        return $normalized;
    }

    private function readPassword(string $prompt = 'Password Owner (minimal 12 karakter): '): string
    {
        $password = (string) $this->command->secret($prompt);

        if (mb_strlen($password) < 12) {
            $this->error('Password minimal 12 karakter. Seeder dibatalkan tanpa perubahan.');
            $this->fail();
        }

        if (preg_match('/\s/', $password)) {
            $this->error('Password tidak boleh mengandung spasi. Seeder dibatalkan tanpa perubahan.');
            $this->fail();
        }

        return $password;
    }

    private function existingOwnerCount(): int
    {
        return User::query()
            ->role('owner')
            ->whereNull('deleted_at')
            ->count();
    }
}
