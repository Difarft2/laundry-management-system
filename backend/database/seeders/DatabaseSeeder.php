<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            AppSettingSeeder::class,
            MetodePembayaranSeeder::class,
            WaktuLayananSeeder::class,
            LayananSeeder::class,
        ]);

        // Owner pertama TIDAK dibuat otomatis. Gunakan mekanisme aman:
        //   php artisan db:seed --class=OwnerSetupSeeder
        // (interactive; menolak bila sudah ada akun Owner).
        //
        // Akun demo (Owner/Admin/Karyawan/Kurir dengan password publik) hanya
        // tersedia Development/testing dan TIDAK dijalankan di sini.
        //   php artisan db:seed --class=AdminUserSeeder --force
    }
}
