# Test Plan — Laundry Management Systemment System

## 1. Tujuan

Memastikan fitur Laundry Management System berjalan sesuai kebutuhan operasional, aturan bisnis, keamanan akses, dan integritas transaksi. Pengujian mencakup backend, kontrak API, frontend, regresi, serta penerimaan pengguna.

## 2. Ruang lingkup

### 2.1 Fungsional

- Autentikasi, sesi, dan identitas pengguna.
- Role dan permission untuk Owner, Admin, Karyawan, dan Kurir.
- Data operasional: pelanggan, layanan, pesanan, detail layanan, pembayaran, proses laundry, dan antar-jemput.
- Modul keuangan: pemasukan, pengeluaran, akun kas, transfer, pembayaran pengeluaran, saldo awal, refund, rekonsiliasi, laba rugi, arus kas, laporan, dan budget sesuai fitur yang benar-benar aktif.
- Pengelolaan pengguna, pengaturan, dan persetujuan.
- Landing page dan pelacakan pesanan publik.

### 2.2 Nonfungsional dan teknis

- Validasi input dan penanganan error.
- Otorisasi server-side (401/403) dan pembatasan akses data.
- Integritas transaksi, idempotensi, dan pencegahan double counting.
- Kompatibilitas endpoint aktif serta regresi API V1.
- Frontend build dan TypeScript type-check.

### 2.3 Di luar cakupan otomatis

UAT visual/manual, usability, dan verifikasi hasil berdasarkan proses nyata tetap memerlukan pelaksanaan pengguna. Automated test tidak menggantikan sign-off UAT.

## 3. Pendekatan pengujian

| Jenis | Tujuan | Bukti minimum |
|---|---|---|
| Unit test | Menguji fungsi/service secara terisolasi | Output PHPUnit |
| Feature/API test | Menguji endpoint, validasi, autentikasi, dan permission | Output test dan response assertion |
| Regression test | Memastikan perbaikan tidak merusak perilaku lama | Hasil suite terkait |
| Frontend quality gate | Memastikan type-check dan build berjalan | Exit code 0 dan log |
| UAT | Memastikan alur dapat diterima pengguna | Checklist, hasil aktual, bukti, persetujuan |

## 4. Peran pengujian

- **Developer/QA:** menyiapkan skenario, menjalankan automated test, mencatat temuan, dan memperbaiki dokumentasi hasil.
- **Owner:** memvalidasi alur bisnis, akses Owner, proses keuangan, dan memberikan keputusan penerimaan.
- **Admin:** memvalidasi fungsi administrasi yang memang diberikan kepada Admin.
- **Karyawan:** memvalidasi pesanan, pembayaran, proses laundry, dan permintaan refund sesuai hak akses.
- **Kurir:** memvalidasi tugas antar-jemput dan perubahan status yang diizinkan.

## 5. Lingkungan

- Backend: Laravel + PHPUnit.
- Frontend dashboard: Vue/Vite + TypeScript.
- Database test: database terisolasi `laundry_phase1_test` atau database testing disposable yang secara eksplisit disetujui.
- Konfigurasi test repository berada di `backend/phpunit.xml`; konfigurasi tersebut menunjuk ke MySQL database `laundry_phase1_test`.

**Larangan:** jangan arahkan test yang melakukan write/migration ke database operasional `laundry`. Jangan menjalankan `migrate:fresh` sebelum memastikan target database benar dan aman.

## 6. Kriteria masuk

- Branch/commit yang diuji telah ditentukan.
- Dependency tersedia dan konfigurasi environment telah diperiksa.
- Database test terisolasi dan dapat digunakan.
- Akun/fixture test tersedia.
- Tidak ada instruksi yang mengizinkan penggunaan database operasional.

## 7. Kriteria keluar

- Automated test yang termasuk dalam klaim hasil telah selesai dan seluruhnya lulus.
- Build dan type-check lulus jika termasuk dalam quality gate.
- Tidak ada temuan Critical/High yang belum diputuskan.
- Test yang belum dijalankan dicatat sebagai `NOT RUN` atau `BLOCKED`.
- UAT memiliki hasil aktual, bukti, dan keputusan Owner sebelum dinyatakan diterima.

## 8. Aturan pelaporan

Setiap hasil harus menyebutkan tanggal, branch/commit, perintah, lingkungan, jumlah test, assertions, status, dan batasan. Hasil dari eksekusi yang berbeda tidak boleh digabung menjadi satu angka tanpa penjelasan.
