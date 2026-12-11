# 1. Memulai dan Navigasi Aplikasi

## 1.1 Persiapan
Siapkan:
- alamat dashboard dari pengelola aplikasi;
- akun pengguna yang sudah dibuat dan disetujui;
- browser modern dan koneksi jaringan yang stabil.

Jangan menggunakan akun orang lain. Jangan membagikan password atau token sesi.

## 1.2 Masuk ke aplikasi
1. Buka alamat dashboard.
2. Masukkan email dan password akun.
3. Tekan tombol masuk.
4. Jika berhasil, aplikasi akan membuka halaman dashboard sesuai role.
5. Jika gagal, periksa kembali email/password dan status akun. Jika tetap gagal, hubungi Owner/pengelola sistem.

**[Screenshot aktual diperlukan: halaman login dan dashboard setelah login]**

## 1.3 Dashboard berdasarkan role
Dashboard mengikuti role akun yang sedang masuk. Karyawan diarahkan ke Dashboard Karyawan; role lain diarahkan ke dashboard utama. Isi dashboard dan ringkasan yang terlihat dapat berbeda.

Dashboard utama dapat memuat ringkasan pesanan, aktivitas, antrean laundry, tugas antar-jemput, permintaan pickup, dan ringkasan keuangan sesuai permission. Data diperbarui otomatis secara berkala ketika sesi aktif.

## 1.4 Navigasi
Menu yang tercatat pada frontend branch referensi meliputi:
- Operasional: Pesanan, Proses Laundry, Kurir.
- Keuangan/aktivitas: Pembayaran, Riwayat Pembayaran, Rekap Harian.
- Administrasi: Pengguna, Role & Permission, Pengaturan Sistem.
- Beberapa halaman master/legacy seperti Layanan, Waktu Layanan, Metode Pembayaran, dan Laporan & Histori dapat muncul hanya jika tersedia dan diizinkan.

Label atau kelompok menu dapat berbeda antarversi. Ikuti label yang tampil di aplikasi yang digunakan.

## 1.5 Akun Saya dan keluar
Gunakan menu akun pada bagian header untuk membuka pengaturan akun jika tersedia. Setelah selesai bekerja, gunakan opsi keluar/log out. Jangan hanya menutup tab pada komputer bersama.

## 1.6 Akses ditolak
Jika muncul halaman Akses Ditolak:
- akun berhasil dikenali, tetapi tidak memiliki permission untuk halaman/tindakan tersebut; atau
- akses dibatasi oleh role/kebijakan backend.

Kembali ke halaman sebelumnya. Minta Owner memeriksa hak akses bila tugas tersebut memang bagian dari pekerjaan.
