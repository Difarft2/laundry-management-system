# Instalasi Awal, Admin Bootstrap, dan Demo/Testing Seeder

Dokumen ini menjelaskan cara menginstal aplikasi **Laundry Management System** dari nol, membuat Admin pertama melalui `rbac:bootstrap-admin`, dan menjalankan seeder demo (hanya untuk Development/Testing).

---

## 1. Prasyarat

- PHP 8.2+ dengan ekstensi: pdo_mysql, mbstring, bcmath, ctype, curl, dom,
  fileinfo, filter, gd, json, openssl, pcre, tokenizer, xml
- Composer 2.x
- MySQL/MariaDB (mis. 10.4+ / 10.11+)
- Node.js 18+ & npm (hanya untuk frontend `dashboard/`)

---

## 2. Instalasi Backend (Fresh Production)

Jalankan di direktori `backend/`:

```bash
composer install
cp .env.example .env
# Isi APP_KEY, DB_*, dll.
php artisan key:generate
php artisan migrate
php artisan db:seed
```

> **Catatan:** `php artisan migrate --seed` juga aman dan akan menjalankan
> seeder (RolePermission, AppSetting, MetodePembayaran, WaktuLayanan, Layanan)
> **tanpa** membuat akun demo atau Owner. Admin pertama harus dibuat secara
> terpisah melalui `rbac:bootstrap-admin` (lihat bagian 3).

---

## 3. Membuat Admin Pertama (Wajib, Produksi)

Setelah migrasi & seeder data selesai, jalankan perintah bootstrap Admin secara
**interaktif** (SSH terminal atau `docker run -it` / `docker compose exec`):

```bash
php artisan rbac:bootstrap-admin
```

Perintah ini akan meminta:

1. **Nama Admin** (required)
2. **Email Admin** (required, format valid)
3. **Password Admin** (min. 12 karakter, tidak mengandung spasi)
4. **Konfirmasi Password** (harus sama)

Aturan penting:

- **Password tidak ditulis** ke layar (gunakan `secret` prompt) dan **tidak
  dicatat** ke log.
- Perintah **menolak** bila database yang dituju adalah `information_schema`,
  `mysql`, `performance_schema`, atau `sys`.
- Perintah **menolak** bila nama database tidak ketika ditulis konfirmasi.
- Perintah **menolak** bila ada Admin yang **pernah ada** (aktif maupun
  soft-deleted). Ini mencegah takeover sistem.
- Perintah **menolak** bila bootstrap state sudah pernah dijalankan (marker
  `rbac_bootstrap_states.key = 'admin'`).
- Perintah **menolak** bila email sudah terdaftar di tabel `users`.
- Kata sandi **minimal 12 karakter**.

Contoh jalankan interactive:

```bash
php artisan rbac:bootstrap-admin

> CAUTION: You are about to bootstrap an Admin account on database: 'laundry'.
> Type the database name to confirm: 'laundry'
> Admin Full Name: [di-enterkan]
> Admin Email: [di-enterkan]
> Admin Password (min 12 characters): [tersembunyi]
> Confirm Password: [tersembunyi]
> Successfully bootstrapped Admin: admin@example.com
```

Setelah berhasil, login sebagai Admin dan buat Owner lewat API:

```bash
# Login sebagai Admin, dapatkan token Sanctum
curl -X POST http://localhost/api/v1/sanctum/token \
  -d "email=admin@example.com" -d "password=your_password"

# Buat Owner (Admin punya hak untuk membuat Owner)
curl -X POST http://localhost/api/v1/users \
  -H "Authorization: Bearer $token" \
  -d "name=Owner Laundry" -d "email=owner@example.com" \
  -d "password=Password123456!" -d "password_confirmation=Password123456!" \
  -d "roles[]=owner"
```

> **Non-interactive (CI/CD):** perintah `rbac:bootstrap-admin` tidak mendukung
> non-interactive untuk keamanan password. Untuk provisioning otomatis,
> gunakan API seperti di atas setelah Admin dibuat (atau jalankan perintah
> di lingkungan yang aman dengan stdin TTY).

---

## 4. Seeder Demo / Testing (Hanya Development/Testing)

Seeder demo (AdminUserSeeder) **tidak** dijalankan otomatis. Diaktifkan
eksplisit dengan flag `--force` (dan lingkungan `local`/`testing`).

### 4.1 Konsep keamanan

- Seeder hanya boleh berjalan pada `APP_ENV=local` atau `APP_ENV=testing`.
  Pada `production`, seeder akan **dibatalkan** (tanpa membuat akun).
- Diperlukan `--force` flag atau `config('seeders.demo_accounts') = true`
  (di-set via env `SEED_DEMO_ACCOUNTS=1` atau tinker) untuk memasang demo.
- Demo menggunakan password publik yang diketahui. **Jangan** dijalankan pada
  lingkungan yang memiliki data operasional riil.

### 4.2 Cara menjalankan demo

**Opsi A — via artisan (default env local/testing):**

```bash
php artisan db:seed --class=AdminUserSeeder --force
```

**Opsi B — via config (jika seeder dijalankan ulang):**

```bash
# via tinker
php artisan tinker --execute="config(['seeders.demo_accounts' => true]);"

php artisan db:seed --class=AdminUserSeeder --force
```

Akun demo yang dibuat (jika belum ada; tidak menimpa yang sudah ada):

| Nama | Email | Password | Role |
|------|-------|----------|------|
| Owner Laundry | `owner@owner.com` | `owner123` | owner |
| Administrator | `admin@admin.com` | `admin123` | admin |
| Karyawan Laundry | `karyawan@karyawan.com` | `karyawan123` | karyawan |
| Kurir Laundry | `kurir@kurir.com` | `kurir123` | kurir |

> **PENTING:** Password demo bersifat publik. Hanya untuk akun demo lokal
> Development/Testing. Jangan jalankan pada database operasional.

Seeder hanya **membuat** akun yang belum ada. Akun yang sudah ada (termasuk
password & role yang sudah diubah pengguna) **tidak** ditimpa.

### 4.3 Demo dataset yang lengkap

Untuk memuat data demo (pelanggan, pesanan, pembayaran, dsb.), gunakan
perintah konsole:

```bash
php artisan demo:seed
```

Perintah ini hard-gated ke MySQL lokal `127.0.0.1:3306` database `laundry`,
tidak berjalan bila `BI_DB_MIGRATION_TARGET` di-set, dan mendeteksi data
demo (key `DEMO-CUST-`/`DEMO-ORD-`) untuk mencegah duplikat. Gunakan pada
database lokal/dev yang bersih.

---

## 5. Prosedur Instalasi Awal (Production)

1. Membuat database MariaDB.
2. Mengatur koneksi database pada `.env`.
3. Memastikan `BI_DB_GUARD_ENABLED=true` (atau tidak di-set, default true).
4. Menjalankan `php artisan migrate`.
5. Menjalankan `php artisan db:seed` (DatabaseSeeder) untuk role/permission
   dan master data.
6. Menjalankan `php artisan rbac:bootstrap-admin` secara **interaktif** untuk
   membuat Akun Admin pertama (kata sandi baru).
7. Login sebagai Admin.
8. Menggunakan API `users.store` sebagai Admin untuk membuat Owner.
9. Owner membuat akun Karyawan/Kurir melalui API.
10. Memeriksa konfigurasi awal aplikasi.
11. Memastikan role dan permission telah tersedia.

---

## 6. Pemisahan Demo, Testing, dan Production

| Lingkungan  | Penggunaan Seeder                              |
| ----------- | ---------------------------------------------- |
| Development | Initial setup, rbac:bootstrap-admin, dan data demo sesuai kebutuhan. |
| Testing     | Data khusus pengujian otomatis.              |
| Production  | Migrate + db:seed + rbac:bootstrap-admin (interaktif). |

Data demo tidak boleh masuk ke production secara otomatis.

---

## 7. Pengujian Seeder

Pengujian dilakukan melalui:

```text
backend/tests/Feature/SeederIdempotencyAndRbacAuditTest.php
```

Berdasarkan hasil audit terakhir, pengujian mencakup:

- Instalasi baru tanpa akun demo otomatis.
- Perilaku `migrate --seed`.
- Idempotency `DatabaseSeeder`.
- Pelestarian konfigurasi aplikasi, metode, waktu layanan, layanan.
- Kesesuaian role dan permission.
- Rekonsiliasi migration terhadap permission lama.
- Idempotency migration.
- Penolakan pembuatan Owner ketika email sudah digunakan.
- Bootstrap-admin refuses if Admin already exists.

---

## 8. Referensi

- `DATABASE_DESIGN.md`
- `DATABASE_SCHEMA.md`
- `DATABASE_RELATIONSHIP.md`
- `DATABASE_MIGRATIONS.md`
- `RBAC_PHASE2_IMPLEMENTATION.md`
