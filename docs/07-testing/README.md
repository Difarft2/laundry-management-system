# Dokumentasi Pengujian — Laundry Management System

## Isi dokumen

| File | Kegunaan | Status |
|---|---|---|
| `01-test-plan.md` | Tujuan, ruang lingkup, pendekatan, lingkungan, dan kriteria pengujian | Reviewed |
| `02-test-cases.md` | Katalog skenario fungsional, validasi, dan hak akses | Reviewed |
| `03-regression-test.md` | Daftar area regresi dan perintah pengujian ulang | Reviewed |
| `04-user-acceptance-test.md` | Skenario UAT dan lembar pencatatan penerimaan pengguna | Draft — menunggu eksekusi/sign-off |
| `05-test-results.md` | Ringkasan hasil otomatis terakhir dan batasan bukti | Reviewed |

## Ringkasan hasil yang dicatat

Laporan terakhir yang disampaikan pada 10 Desember 2026 menyatakan **141/141 test lulus dengan 1.261 assertions**. Angka tersebut dicatat sebagai hasil laporan terakhir, bukan hasil eksekusi ulang dalam penyusunan dokumen ini.

UAT manual pengguna tidak otomatis dianggap lulus hanya karena automated test lulus. UAT tetap perlu dijalankan oleh pengguna/pemilik proses dan dilengkapi bukti serta persetujuan.

## Prinsip status

- `PASS`: langkah sesuai expected result dan memiliki hasil/bukti yang dapat ditelusuri.
- `FAIL`: hasil aktual berbeda dari expected result.
- `BLOCKED`: pengujian tidak dapat dilanjutkan karena prasyarat/lingkungan.
- `NOT RUN`: belum dieksekusi.
- `DEFERRED`: sengaja ditunda berdasarkan keputusan yang dicatat.

Jangan mengubah status menjadi `PASS` hanya berdasarkan inspeksi kode atau asumsi.

## Batas keselamatan data

- Pengujian yang memerlukan database harus memakai database testing terisolasi, misalnya `laundry_phase1_test`.
- Jangan menjalankan `migrate:fresh`, seeder destruktif, reset data, atau pengujian tulis terhadap database operasional `laundry`.
- Periksa konfigurasi environment dan nama database sebelum menjalankan test.
- Dokumen ini tidak mengubah source code, route, migration, seeder, atau data aplikasi.

## Catatan konsolidasi

Repository memiliki dokumen testing historis di `docs/testing/`, termasuk rencana lama yang berorientasi BI V2 dan laporan Phase 0/Phase 1. Sebagian status dan cakupannya tidak lagi mewakili kondisi implementasi terbaru. Paket ini disusun sebagai dokumentasi ringkas yang mengikuti hasil dan kontrak terbaru; dokumen historis tidak dihapus atau diubah oleh pekerjaan ini.
