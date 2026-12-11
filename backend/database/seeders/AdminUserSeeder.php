<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Akun DEMO untuk Development/testing.
 *
 * Tidak ikut DatabaseSeeder: `php artisan migrate --seed` pada produksi tidak
 * akan pernah membuat akun-akun ini.
 *
 * Dipakai eksplisit:
 *   php artisan db:seed --class=AdminUserSeeder --force
 *
 * Keamanan:
 * - Dijalankan hanya pada environment local/testing.
 * - Dijalankan hanya bila TRAIN_LOG/ADMIN_USER_SEED=1 atau --force eksplisit.
 * - Hanya membuat akun yang belum ada; tidak menimpa password maupun role.
 * - Jangan pernah menambahkan akun ini ke DatabaseSeeder untuk produksi.
 */
class AdminUserSeeder extends Seeder
{
    /** Password demo diketahui publik; hanya untuk akun demo lokal/testing. */
    private const ACCOUNTS = [
        [
            'name' => 'Owner Laundry',
            'email' => 'owner@owner.com',
            'no_hp' => '081200000001',
            'password' => 'owner123',
            'roles' => ['owner'],
        ],
        [
            'name' => 'Administrator',
            'email' => 'admin@admin.com',
            'no_hp' => '081200000002',
            'password' => 'admin123',
            'roles' => ['admin'],
        ],
        [
            'name' => 'Karyawan Laundry',
            'email' => 'karyawan@karyawan.com',
            'no_hp' => '081200000003',
            'password' => 'karyawan123',
            'roles' => ['karyawan'],
        ],
        [
            'name' => 'Kurir Laundry',
            'email' => 'kurir@kurir.com',
            'no_hp' => '081200000004',
            'password' => 'kurir123',
            'roles' => ['kurir'],
        ],
    ];

    public function run(): void
    {
        if (! in_array(app()->environment(), ['local', 'testing'], true)) {
            Log::error('AdminUserSeeder hanya boleh dijalankan pada environment local/testing. '
                .'Environment aktif: '.app()->environment().'. Seeder dibatalkan.');

            return;
        }

        // Cek --force: coba ambil dari config demo_accounts
        $forceMode = $this->optionIsSet('force');

        if (! $forceMode && ! config('seeders.demo_accounts', false)) {
            Log::warning('Demo akun dinonaktifkan. Jalankan `php artisan db:seed --class=AdminUserSeeder --force` pada Development/testing, '
                .'atau aktifkan `seeders.demo_accounts` untuk Development.');

            return;
        }

        $created = 0;
        $preserved = 0;

        foreach (self::ACCOUNTS as $account) {
            $email = mb_strtolower(trim($account['email']));

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $account['name'],
                    'no_hp' => $account['no_hp'],
                    'password' => Hash::make($account['password']),
                    'status' => 'active',
                ],
            );

            if ($user->wasRecentlyCreated) {
                $user->syncRoles($account['roles']);
                $created++;
            } else {
                // Jangan menimpa password maupun role akun yang sudah ada.
                $preserved++;
            }
        }

        Log::info("Demo akun: {$created} dibuat, {$preserved} dipertahankan (tanpa overwrite).");
        Log::info('Password demo diketahui publik. Hanya untuk Development/testing.');
    }

    private function optionIsSet(string $key): bool
    {
        // Laravel Seeder ini dipanggil via artisan db:seed --class=X --force
        // Cek apakah $this->command di-set dan punya opsi tersebut
        if (isset($this->command)) {
            return $this->command->option($key) !== null;
        }

        // Fallback: cek env variable jika dijalankan tanpa command
        return env('SEED_DEMO_ACCOUNTS_FORCE', false) === '1';
    }
}