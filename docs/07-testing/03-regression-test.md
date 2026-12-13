# Regression Test — Laundry Management Systemment System

**Status:** Reviewed

## 1. Tujuan

Regression test dijalankan setelah perubahan fitur, permission, route, migration, seeder, service keuangan, atau komponen frontend untuk memastikan perilaku yang sudah benar tetap terjaga.

## 2. Area regresi prioritas

| Prioritas | Area | Fokus regresi |
|---|---|---|
| P0 | Autentikasi & RBAC | Guest 401; role tanpa permission 403; role yang berwenang tetap dapat mengakses |
| P0 | Pesanan & status | Pembuatan pesanan, pembatalan, proses, penyelesaian, dan kompatibilitas V1 |
| P0 | Pembayaran | Nominal terbayar, sisa tagihan, retry, dan anti double count |
| P0 | Refund | Request oleh Karyawan; approve/reject/pay/void oleh Owner; idempotensi dan dampak finansial |
| P0 | Keuangan | Pendapatan akrual, uang muka, beban, pembayaran, transfer, refund liability, dan saldo kas |
| P1 | Antar-jemput | Penugasan, aktor yang boleh mengubah status, dan urutan transisi |
| P1 | Pelacakan publik | Kode valid/tidak valid dan pembatasan informasi |
| P1 | Pengguna/pengaturan | Proteksi role dan operasi administrasi |
| P1 | Frontend | Type-check, build, navigasi dan kontrol akses berbasis permission |

## 3. Perintah pemeriksaan

Jalankan dari root repository pada lingkungan lokal yang sudah disiapkan.

### Backend

```bash
cd backend
vendor/bin/phpunit
```

Atau melalui Artisan:

```bash
cd backend
php artisan test
```

Untuk satu file test:

```bash
cd backend
vendor/bin/phpunit tests/Feature/RefundWorkflowTest.php
```

Untuk mencari daftar test yang ditemukan:

```bash
cd backend
vendor/bin/phpunit --list-tests
```

### Frontend

```bash
cd dashboard
npx vue-tsc --build
npm run build
```

Perintah aktual dapat berbeda bila script package.json pada branch yang diuji berubah; periksa `dashboard/package.json` sebelum menjalankan.

## 4. Urutan regression

1. Catat branch dan commit yang diuji.
2. Pastikan `.env.testing`/konfigurasi PHPUnit mengarah ke database test terisolasi.
3. Jalankan test backend.
4. Jalankan regression test terarah untuk area yang berubah.
5. Jalankan type-check dan build frontend.
6. Jalankan UAT manual untuk alur yang terdampak.
7. Catat hasil PASS/FAIL/BLOCKED/NOT RUN dan lampirkan log/bukti.

## 5. Perlindungan data

Jangan menggunakan database operasional. Jangan menjalankan migration yang menghapus/membangun ulang schema sebelum database target diperiksa dan tindakan tersebut disetujui. Jangan menggunakan `migrate:fresh` sebagai langkah rutin pada database yang tidak secara eksplisit disposable.

## 6. Bukti minimum

- Output perintah dan exit code.
- Branch/commit dan waktu eksekusi.
- Nama database testing (tanpa kredensial).
- Daftar test yang dijalankan dan ringkasan assertions.
- Screenshot/response untuk UAT manual.
- Issue/bug ID jika hasil gagal.
