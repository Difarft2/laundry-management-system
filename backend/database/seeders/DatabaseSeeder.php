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
        //   php artisan rbac:bootstrap-admin (interaktif; menolak bila sudah ada akun Owner).
        //
        // Akun demo (Owner/Admin/Karyawan/Kurir dengan password publik) hanya
        // tersedia Development/testing dan TIDAK dijalankan di sini.
        //   php artisan db:seed --class=AdminUserSeeder --force
        //
        // Bootstrap Admin (untuk produksi) adalah satu-satunya cara membuat akun Admin pertama.
        // Ini mencakup nama, email, dan password baru yang diminta secara interaktif.
        // Pastikan Anda menggunakan database yang benar sebelum menjalankan perintah ini.
    }
}
