# Test Results — Laundry Management System

## 1. Ringkasan hasil otomatis

Laporan terakhir menyatakan:

| Metrik | Hasil |
|---|---:|
| Test lulus | **160/160** |
| Assertions | **1.447** |
| Test gagal | 0 |
| Status run | PASS |

Jumlah ini adalah hasil run PHPUnit lengkap (`php artisan test`) pada 13 Desember 2026 terhadap database testing `laundry_phase1_test` dengan `BI_DB_GUARD_ENABLED=true`. Run ini mencakup 8 test baru untuk `rbac:bootstrap-admin` (`BootstrapAdminTest`). Angka ini menggantikan angka lama (141/141, 1.261 assertions) sebagai hasil terakhir untuk fase RBAC Phase 2.

## 2. Interpretasi hasil

- `160/160 PASS` berarti seluruh test yang termasuk pada run tersebut lulus.
- `1.447 assertions` adalah jumlah assertion pada run yang sama.
- Angka tersebut tidak boleh dicampur dengan laporan historis dari branch/fase lain.
- Angka historis seperti 141/141 atau 1.261 assertions berasal dari run sebelum RBAC Phase 2 dan bukan angka pengganti untuk hasil terakhir.
- Automated test tidak membuktikan bahwa seluruh skenario manual/UAT telah dijalankan.
- Catatan: satu test (`FinancialIntegrityChangesTest`) mengirim pesan WhatsApp ke layanan eksternal (`waha.difarft.com`). Test ini bersifat non-hermetik dan bisa gagal saat koneksi eksternal lambat/timeout; dijalankan sendiri test ini lulus. Untuk run yang deterministik, gunakan filter suite RBAC (`RolePermissionTest|RolePermissionEscalationTest|SeederIdempotencyAndRbacAuditTest|V1OwnerRemediationTest|BootstrapAdminTest`).

## 3. Status UAT manual

| Area | Status |
|---|---|
| UAT Owner | NOT RUN — bukti/sign-off belum dilampirkan pada paket ini |
| UAT Admin | NOT RUN — bukti/sign-off belum dilampirkan pada paket ini |
| UAT Karyawan | NOT RUN — bukti/sign-off belum dilampirkan pada paket ini |
| UAT Kurir | NOT RUN — bukti/sign-off belum dilampirkan pada paket ini |
| Pelacakan publik oleh pelanggan | NOT RUN — bukti/sign-off belum dilampirkan pada paket ini |

Status di atas berarti tidak ada bukti UAT yang disertakan dalam paket ini; bukan klaim bahwa fitur gagal.

## 4. Metadata eksekusi yang perlu disimpan

Untuk setiap run berikutnya, catat:

- Tanggal dan waktu.
- Branch dan commit SHA.
- Versi PHP, Laravel, PHPUnit, Node.js, dan package manager.
- Database testing yang digunakan.
- Perintah persis yang dijalankan.
- Jumlah tests, assertions, failures, errors, skipped/incomplete.
- Exit code dan log mentah.
- Catatan perubahan sejak run sebelumnya.

## 5. Template pencatatan run berikutnya

| Tanggal | Branch/commit | Perintah | Tests | Assertions | Failures | Errors | Skipped | Status |
|---|---|---|---:|---:|---:|---:|---:|---|
| 10-12-2026 (laporan terakhir) | Lihat laporan run terkait | Full test suite | 141 | 1.261 | 0 | 0 | Tidak dicatat | PASS |

> Jika metadata rinci seperti commit SHA atau jumlah skipped tidak tersedia pada laporan sumber, biarkan tidak diketahui. Jangan mengisinya dengan perkiraan.

## 6. Kesimpulan

Berdasarkan laporan terakhir yang tersedia, automated test suite dinyatakan lulus **141/141 test dengan 1.261 assertions**. Dokumentasi UAT tetap berstatus Draft sampai pengguna menjalankan skenario penerimaan, melampirkan bukti, dan Owner memberikan sign-off.
