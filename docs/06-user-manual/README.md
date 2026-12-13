# User Manual — Laundry Management Systemment System

**Status:** Draft awal berbasis source UI yang diaudit
**Target lokasi repository:** `docs/06-user-manual/`
**Branch referensi:** `feature/full-financial-management-implementation`

## Tujuan
Panduan ini membantu Owner, Admin, Karyawan, dan Kurir menggunakan dashboard Laundry Management System serta memahami alur operasional. Isi disusun dari halaman Vue, router, sidebar, dan aturan bisnis yang tersedia pada branch referensi.

## Daftar panduan
1. [Memulai dan navigasi aplikasi](01-memulai-dan-navigasi.md)
2. [Panduan Owner](02-panduan-owner.md)
3. [Panduan Admin](03-panduan-admin.md)
4. [Panduan Karyawan](04-panduan-karyawan.md)
5. [Panduan Kurir](05-panduan-kurir.md)
6. [Alur operasional laundry](06-alur-operasional.md)
7. [Pelacakan publik](07-pelacakan-publik.md)
8. [Kendala umum dan keamanan](08-kendala-dan-keamanan.md)

## Penting: status dokumentasi
Dokumen ini adalah draft awal, bukan klaim bahwa semua prosedur sudah tervalidasi melalui uji langsung di browser. Screenshot aktual belum disertakan. Bagian bertanda **[Screenshot aktual diperlukan]** harus diisi menggunakan tangkapan layar dari aplikasi yang sedang berjalan sebelum manual dinyatakan final.

Nama menu, tombol, dan akses dapat berubah berdasarkan versi aplikasi, role, permission, dan konfigurasi. Jika menu tidak terlihat, jangan mencoba mengaksesnya dengan memanipulasi URL; hubungi Owner/pengelola sistem.

## Ruang lingkup
Panduan mencakup login, navigasi, dashboard, pesanan, pembayaran, proses laundry, antar-jemput, rekap harian, pengelolaan pengguna/permission, pengaturan, dan tracking publik. Fitur yang tidak ditemukan sebagai halaman aktif pada branch referensi tidak dinyatakan sebagai fitur yang tersedia.

## Sumber implementasi yang menjadi acuan
- `dashboard/src/router/index.ts`
- `dashboard/src/components/layout/app-layout/sidebar/data.ts`
- `dashboard/src/views/Orders/`
- `dashboard/src/views/Payments/`
- `dashboard/src/views/LaundryProcess/`
- `dashboard/src/views/Courier/`
- `dashboard/src/views/Employee/`
- `dashboard/src/views/Users/`
- `dashboard/src/views/Settings/`
