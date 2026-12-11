# Authentication API

Base path: `/api/v1`. Login publik; endpoint lainnya memerlukan Sanctum.

## Login
`POST /auth/login`

Publik. Throttle 5 request/menit.

```json
{
  "email": "owner@example.test",
  "password": "your-password",
  "device_name": "web-browser"
}
```
- `email`: wajib, format email.
- `password`: wajib.
- `device_name`: opsional, label token/perangkat.

Berhasil mengembalikan data autentikasi dan token. Simpan token secara aman dan jangan log token.

## Logout
`POST /auth/logout`

Bearer token Sanctum. Mengakhiri token yang sedang digunakan.

## Current user
`GET /auth/me`

Mengembalikan identitas user dan informasi role/permission yang disediakan controller.

## Update profile
`PUT /auth/profile`

```json
{
  "name": "Nama Pengguna",
  "email": "user@example.test"
}
```
`name` dan `email` wajib; email harus unik kecuali email milik user aktif.

## Update password
`PUT /auth/password`

```json
{
  "current_password": "old-password",
  "password": "new-password",
  "password_confirmation": "new-password"
}
```
Password saat ini harus benar dan password baru mengikuti aturan validasi backend.

| HTTP | Arti |
|---|---|
| 200 | Berhasil |
| 401 | Token tidak ada/tidak valid |
| 422 | Validasi gagal |
