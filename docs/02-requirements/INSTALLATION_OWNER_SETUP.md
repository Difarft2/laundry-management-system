# Instalasi Awal, Owner Pertama, dan Demo/Testing Seeder

Dokumen ini menjelaskan cara menginstal aplikasi **Pemuda Laundry** dari nol, membuat
Owner pertama, dan menjalankan seeder demo (hanya untuk Development/Testing).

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
php artisan db:seed --class=RolePermissionSeeder
php artisan db:seed --class=AppSettingSeeder
php artisan db:seed --class=MetodePembayaranSeeder
php artisan db:seed --class=WaktuLayananSeeder
php artisan db:seed --class=LayananSeeder
```

> **Catatan:** `php artisan migrate --seed` juga aman dan akan menjalankan
> sebuat seeder data (RolePermission, AppSetting, MetodePembayaran,
> WaktuLayanan, Layanan) **tanpa** membuat akun demo. Owner pertama harus
> dibuat secara terpisah (lihat bagian 3).

---

## 3. Membuat Owner Pertama (Wajib, Produksi)

Setelah migrasi & seeder data selesai, jalankan seeder Owner pertama secara
**interaktif** (SSH terminal atau `docker run -it` / `docker compose exec`):

```bash
php artisan db:seed --class=OwnerSetupSeeder
```

Seeder akan meminta:

1. **Nama Owner** (required)
2. **Email Owner** (required, format valid)
3. **Nomor HP Owner** (opsional, kosongkan bila tidak ada)
4. **Password Owner** (min. 12 karakter, tanpa spasi)
5. **Konfirmasi Password** (harus sama)

Aturan penting:

- **Password tidak ditampilkan** di layar (gunakan `secret` prompt) dan **tidak
  dicatat** di log.
- Seeder **menolak** bila akun Owner sudah ada (cek ke `users` role `owner`).
  Jika sudah ada, tulis: *"Akun Owner aktif/terdaftar sudah ada. Seeder
  dibatalkan tanpa perubahan."* — jalankan prosedur reset password melalui API
  admin/owner saja.
- Seeder **menolak** bila email sudah terdaftar (apapun role).
- Seeder **tidak** menimpa password/role/data akun yang sudah ada.

Contoh jalankan interactive:

```bash
php artisan db:seed --class=OwnerSetupSeeder
```

> **Non-interactive (CI/CI-CD):** seeder ini **tidak** mendukung non-interactive.
> Password tidak boleh disuntik via env/argument. Untuk provisioning otomatis,
> gunakan proses berisi admin di mana password diisi melalui mekanisme yang
> diatur dan tidak dicatat (mis. via API `users.store` oleh role owner di
> awal). Jangan set `--force` untuk OwnerSetupSeeder.

Setelah berhasil, verifikasi:

```bash
php artisan tinker --execute="echo \App\Models\User::role('owner')->count() . PHP_EOL;"
```

Output harus `1`.

---

## 4. Seeder Demo / Testing (Hanya Development/Testing)

Seeder demo (AdminUserSeeder) **tidak** dijalankan otomatis. Diaktifkan
eksplisit dengan flag `--force` (dan lingkungan `local`/`testing`).

### 4.1 Konsep keamanan

- Seeder hanya boleh berjalan pada `APP_ENV=local` atau `APP_ENV=testing`.
  Pada `production`, seeder akan **dibatalkan** (tanpa membuat akun).
- Diperlukan `--force` flag atau `config('seeders.demo_accounts') = true`
  (di-set via env `SEED_DEMO_ACCOUNTS=1` atau tinker) untuk memasang demo.
- Demo menggunakan password publik yang diketahui. **Jangan** dijalankan di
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

## 5. Konfigurasi Seeder

`config/seeders.php`:

```php
'demo_accounts' => env('SEED_DEMO_ACCOUNTS', false),
```

Nilai default `false` (aman). Set `true` hanya pada Development/Testing.

---

## 6. RBAC Kontrak (Ringkasan)

Seeder `RolePermissionSeeder` menetapkan matriks peran yang idenpenden
(additive, idempotent, tanpa `syncPermissions`). Untuk database yang sudah
ada, migration `2026_12_10_000001_consolidate_rbac_baseline.php` melakukan
reconciliation forward-only (lihat `docs/` & laporan audit).

| Peran | Proses Laundry | Delivery | Refund | Customers | Expenses | Finance |
|-------|----------------|---------|--------|-----------|----------|---------|
| Owner | read (`laundry.view`) | read only | view/approve/pay/reject/void (**tanpa** request) | review only | **owner only** | manage |
| Admin | read only | read only | **tanpa** akses | **tanpa** akses | **tanpa** akses | **tanpa** manage |
| Karyawan | update (`laundry.update`) | update/assign/verify | view/request (**tanpa** approve/pay) | view/manage (**tanpa** review) | **tanpa** | view |
| Kurir | — | update | **tanpa** akses | **tanpa** akses | **tanpa** | — |

> Owner/Admin **tidak** mutasi Proses Laundry. Karyawan adalah satu-satunya
> yang melakukan mutasi laundry (`laundry.update`). Delivery assign/verify/update
> hanya untuk Karyawan (Owner/Admin read-only). Kurir hanya `delivery.update`
> (dan `delivery.view`).

---

## 7. Verifikasi

Jalankan pada database testing (`laundry_phase1_test`), **bukan** `laundry`:

```bash
cd backend
php artisan config:clear
php artisan test
# atau
./vendor/bin/phpunit
```

Pastikan seluruh test lulus. Seeder idempoten & RBAC terverifikasi oleh
`tests/Feature/SeederIdempotencyAndRbacAuditTest.php`.