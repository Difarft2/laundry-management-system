# Settings API

Base path: `/api/v1`.

## Read settings
`GET /settings`

Publik. Mengembalikan pengaturan publik yang dipakai aplikasi/landing page, bukan seluruh konfigurasi rahasia server.

## Update settings
`PUT /settings`

Sanctum. Permission: `settings.manage`. Payload mengikuti field pengaturan aplikasi yang divalidasi backend.

## Upload logo
`POST /settings/logo`

Sanctum. Permission: `settings.manage`. Menggunakan multipart form-data untuk file. Aturan file/mime/ukuran ditetapkan backend.

## Security
Hanya pengguna berwenang yang boleh mengubah identitas aplikasi. Jangan menyimpan URL/file upload dari input client tanpa validasi backend.
