<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use Illuminate\Database\Seeder;

/**
 * Menyediakan baris pengaturan aplikasi bila belum ada.
 *
 * Idempoten dan non-destructive: nilainya HANYA diisi ketika baris id_setting=1
 * belum ada. Jika pengguna sudah menyesuaikan nama/nomor/logo, nilai tersebut
 * dipertahankan apa adanya (tidak direset ke DEFAULTS).
 */
class AppSettingSeeder extends Seeder
{
    public function run(): void
    {
        $setting = AppSetting::first();

        if ($setting !== null) {
            return;
        }

        AppSetting::create(AppSetting::DEFAULTS);
    }
}