<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Seeder development & akun demo
    |--------------------------------------------------------------------------
    |
    | Seeder ini hanya memengaruhi akun demo. Instalasi default
    | (`php artisan migrate --seed`) TIDAK menambahkan akun demo apa pun.
    |
    | Setiap seeder tetap memeriksa environment dan/atau opsi --force, sehingga
    | menonaktifkan konfigurasi ini pada production tidak cukup untuk membuat
    | akun demo dengan password publik.
    |
    | Development/testing:
    |   APP_ENV=local atau APP_ENV=testing
    |   + `php artisan db:seed --class=AdminUserSeeder --force`
    |
    | Default false: sangat disarankan untuk instalasi pihak lain.
    */
    'demo_accounts' => env('SEED_DEMO_ACCOUNTS', false),

];