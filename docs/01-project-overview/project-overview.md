# Project Overview — Laundry Management System

## 1. Latar Belakang dan Permasalahan

Usaha laundry membutuhkan pengelolaan transaksi dan operasional yang terstruktur agar proses penerimaan pakaian, pencatatan pesanan, pembayaran, pengerjaan, serta penyerahan pakaian dapat dipantau dengan baik.

Pencatatan secara manual berpotensi menimbulkan beberapa kendala, seperti kesalahan pencatatan transaksi, kesulitan memantau antrean pengerjaan, keterlambatan memperoleh informasi status cucian, serta kesulitan memantau pemasukan dan pengeluaran usaha.

**App Laundry Management System** dikembangkan sebagai aplikasi berbasis web untuk membantu digitalisasi proses operasional laundry. Sistem mencakup pengelolaan pelanggan, layanan, pesanan, pembayaran, proses pengerjaan laundry, layanan antar-jemput, pengguna, serta informasi keuangan dan operasional.

Sistem dirancang untuk mendukung aktivitas pemilik usaha (Owner), Admin, Karyawan, dan Kurir dengan pembatasan akses berdasarkan peran dan permission masing-masing.

## 2. Tujuan dan Manfaat Sistem

### 2.1 Tujuan

1. Mendigitalisasi pencatatan pesanan dan transaksi laundry.
2. Mempermudah pengelolaan layanan, harga, dan proses pengerjaan pakaian.
3. Mempermudah pencatatan pembayaran, termasuk pembayaran bertahap.
4. Mempermudah pemantauan status pesanan dan tugas antar-jemput.
5. Menyediakan informasi operasional dan keuangan bagi pihak yang memiliki hak akses.
6. Menerapkan pembatasan akses berdasarkan peran dan permission pengguna.
7. Memungkinkan pelanggan memantau status pesanan melalui halaman pelacakan publik.

### 2.2 Manfaat

- **Bagi Owner:** Membantu memantau aktivitas usaha, pemasukan, pengeluaran, dan laporan yang tersedia.
- **Bagi Admin:** Membantu menjalankan fungsi administrasi sesuai kewenangan yang diberikan.
- **Bagi Karyawan:** Mempermudah pencatatan pesanan, pembayaran, dan pembaruan proses laundry.
- **Bagi Kurir:** Mempermudah penerimaan dan penyelesaian tugas penjemputan maupun pengantaran.
- **Bagi Pelanggan:** Mempermudah pengajuan layanan antar-jemput dan pemantauan status pesanan.

## 3. Ruang Lingkup Aplikasi

Sistem mencakup beberapa kelompok fungsi utama berikut.

| Modul | Cakupan Fungsional |
|---|---|
| Authentication | Login, logout, profil pengguna, dan pengelolaan autentikasi. |
| User Management | Pengelolaan akun pengguna, status akun, dan pengaturan akses sesuai permission. |
| Role & Permission | Pengelolaan peran dan permission pengguna. |
| Service Management | Pengelolaan layanan kiloan dan satuan, harga, serta informasi waktu layanan. |
| Customer Management | Pengelolaan data pelanggan sesuai kewenangan pengguna. |
| Order Management | Pembuatan pesanan, detail pesanan, pencarian, perubahan data sesuai aturan, dan riwayat status. |
| Laundry Process | Pemantauan antrean dan pembaruan tahapan pengerjaan laundry. |
| Payment Management | Pencatatan pembayaran DP, pembayaran bertahap, pelunasan, dan riwayat pembayaran. |
| Cash In | Pemantauan pemasukan yang berasal dari pembayaran layanan laundry. |
| Expenses | Pencatatan dan pengelolaan pengeluaran usaha oleh Owner. |
| Refund | Pengajuan, persetujuan, dan pembayaran pengembalian dana sesuai kewenangan. |
| Cash Management | Pengelolaan informasi akun kas dan perpindahan dana apabila tersedia pada implementasi sistem. |
| Delivery Management | Pengelolaan permintaan, penugasan kurir, dan status antar-jemput. |
| Dashboard | Penyajian ringkasan informasi operasional dan keuangan berdasarkan hak akses. |
| Reports | Penyajian laporan sesuai data dan hak akses pengguna. |
| Public Tracking | Pelacakan status pesanan melalui halaman publik menggunakan kode pesanan. |
| Global Settings | Pengaturan sistem yang tersedia bagi pengguna dengan permission terkait. |

**Catatan ruang lingkup:** Daftar di atas menjelaskan cakupan fungsi sistem, bukan pernyataan bahwa seluruh fungsi telah selesai diimplementasikan. Status aktual setiap modul perlu dicatat berdasarkan hasil audit repository pada branch dan commit yang menjadi acuan.

## 4. Aktor dan Stakeholder

Sistem memiliki empat aktor internal dan satu kelompok pengguna publik.

### 4.1 Owner (Pemilik Usaha)

Owner memiliki kewenangan untuk memantau dan mengelola aspek usaha sesuai permission yang diberikan.

Tanggung jawab dan akses utama:

- Melihat dashboard operasional dan keuangan.
- Melihat informasi pesanan dan proses laundry.
- Mengakses laporan keuangan dan operasional yang tersedia.
- Mengelola pengeluaran.
- Melihat, menyetujui, dan memproses pembayaran refund sesuai alur yang ditentukan.
- Mengakses pengaturan dan pengelolaan sistem sesuai permission.
- Melihat proses laundry dalam mode baca saja; tidak melakukan perubahan status proses laundry.

### 4.2 Admin

Admin bertugas membantu kegiatan administrasi dan operasional sesuai kewenangan yang diberikan.

Akses utama:

- Mengelola administrasi pengguna dan akses sesuai permission.
- Melihat informasi pesanan dan pembayaran sesuai hak akses.
- Melihat proses laundry dalam mode baca saja.
- Membantu verifikasi permintaan antar-jemput sesuai kewenangan.
- Mengakses menu administrasi yang diberikan kepada role Admin.

Admin tidak memiliki kewenangan untuk mengelola pengeluaran maupun memproses refund.

### 4.3 Karyawan (Kasir / Operator)

Karyawan bertanggung jawab menjalankan aktivitas operasional harian laundry.

Akses utama:

- Melihat dan mengelola data pelanggan.
- Membuat serta mengubah pesanan sesuai aturan.
- Mencatat pembayaran pelanggan.
- Memperbarui tahapan proses laundry.
- Melakukan pemindaian QR untuk membantu identifikasi pesanan.
- Mengajukan permintaan refund untuk ditinjau Owner.
- Menjalankan aktivitas operasional sesuai permission.

### 4.4 Kurir

Kurir bertanggung jawab menjalankan tugas penjemputan dan pengantaran pakaian.

Akses utama:

- Melihat tugas antar-jemput yang ditugaskan kepadanya.
- Menerima dan menjalankan tugas sesuai alur operasional.
- Memperbarui status perjalanan dan penyelesaian tugas.
- Melihat informasi pelanggan dan alamat yang diperlukan untuk menjalankan tugas.

Kurir tidak memiliki akses untuk mengelola pesanan, pembayaran, maupun data keuangan.

### 4.5 Pelanggan (Pengguna Publik)

Pelanggan dapat menggunakan fungsi publik yang disediakan sistem tanpa harus masuk ke dashboard internal.

Akses utama:

- Mengajukan permintaan penjemputan atau pengantaran melalui landing page.
- Memantau status pesanan melalui halaman pelacakan publik menggunakan kode pesanan.

## 5. Gambaran Hak Akses

Hak akses ditentukan oleh permission pada backend. Tampilan menu bukan satu-satunya mekanisme pengamanan; setiap permintaan yang mengubah atau membaca data tetap harus divalidasi oleh backend.

| Fitur | Owner | Admin | Karyawan | Kurir |
|---|---|---|---|---|
| Dashboard | Ya | Ya | Ya | Ya |
| Melihat pelanggan | Tidak melalui menu pelanggan | Tidak melalui menu pelanggan | Ya | Tidak |
| Mengelola pesanan | Sesuai permission | Baca saja | Ya | Tidak |
| Melihat proses laundry | Baca saja | Baca saja | Ya | Tidak |
| Mengubah proses laundry | Tidak | Tidak | Ya | Tidak |
| Mencatat pembayaran | Sesuai permission | Sesuai permission | Ya | Tidak |
| Melihat pengeluaran | Ya | Tidak | Tidak | Tidak |
| Mengelola pengeluaran | Ya | Tidak | Tidak | Tidak |
| Mengajukan refund | Tidak | Tidak | Ya | Tidak |
| Menyetujui dan membayar refund | Ya | Tidak | Tidak | Tidak |
| Mengelola tugas antar-jemput | Sesuai permission | Sesuai permission | Sesuai permission | Tugas sendiri |
| Memperbarui status tugas kurir | Tidak | Tidak | Sesuai permission | Tugas sendiri |
| Mengelola role dan permission | Sesuai permission | Sesuai permission | Tidak | Tidak |

**Catatan:** Tabel ini merupakan gambaran kebijakan akses yang dituju. Permission backend tetap menjadi acuan final. Akses yang ditandai "sesuai permission" tidak berarti semua aksi otomatis diizinkan.

## 6. Gambaran Proses Operasional

### 6.1 Proses Pesanan Laundry

1. Pelanggan menyerahkan pakaian kepada pihak laundry.
2. Pihak laundry menerima dan memeriksa pakaian.
3. Berat atau jumlah item ditentukan sesuai jenis layanan.
4. Karyawan membuat pesanan dan mencatat layanan yang dipilih.
5. Sistem menghasilkan kode pesanan dan informasi nota.
6. Pembayaran dapat dilakukan secara langsung atau bertahap.
7. Pakaian masuk ke proses pengerjaan laundry.
8. Karyawan memperbarui tahapan pengerjaan sesuai kondisi aktual.
9. Setelah proses selesai, pakaian disiapkan untuk diserahkan kepada pelanggan.
10. Pesanan dinyatakan selesai setelah pakaian diterima pelanggan.

### 6.2 Proses Pembayaran

Pembayaran merupakan proses yang terpisah dari tahapan pengerjaan laundry.

- Pelanggan dapat melakukan pembayaran DP.
- Pelanggan dapat melakukan pembayaran tambahan secara bertahap.
- Pelanggan dapat melakukan pelunasan.
- Sistem mencatat riwayat pembayaran.
- Status pembayaran ditentukan berdasarkan akumulasi pembayaran yang valid terhadap tagihan.

### 6.3 Proses Antar-Jemput

1. Permintaan antar-jemput dibuat melalui proses yang tersedia.
2. Permintaan diverifikasi apabila memerlukan verifikasi.
3. Kurir ditugaskan untuk menjalankan permintaan.
4. Kurir menjalankan proses penjemputan atau pengantaran.
5. Kurir memperbarui status tugas sesuai aktivitas.
6. Tugas dinyatakan selesai setelah proses antar-jemput diselesaikan.

Penjemputan dan pengantaran merupakan aktivitas logistik yang terpisah dari status pengerjaan laundry.

## 7. Istilah Penting (Glossary)

| Istilah | Penjelasan |
|---|---|
| `kode_pesanan` | Kode unik yang digunakan untuk mengidentifikasi pesanan atau nota. |
| `status_pesanan` | Status utama yang menggambarkan kondisi keseluruhan pesanan. |
| `status_proses` | Status tahapan pengerjaan laundry pada detail layanan. |
| `sub_status` | Status tambahan untuk menjelaskan kondisi tertentu dalam tahapan utama. |
| `DP` | Pembayaran uang muka yang dilakukan pelanggan sebelum pelunasan. |
| `Pembayaran Bertahap` | Pembayaran tagihan yang dilakukan dalam beberapa transaksi. |
| `Sisa Pembayaran` | Nilai tagihan yang belum dibayar berdasarkan total tagihan dikurangi pembayaran valid. |
| `Permission` | Hak khusus yang menentukan tindakan yang dapat dilakukan pengguna. |
| `Role` | Kelompok peran pengguna yang memiliki kumpulan permission tertentu. |
| `RBAC` | Role-Based Access Control, mekanisme pengaturan akses berdasarkan peran pengguna. |
| `Spatie Laravel Permission` | Paket Laravel yang digunakan untuk pengelolaan role dan permission. |

### 7.1 Status Pesanan dan Proses Laundry

Status utama pesanan:

- `menunggu`
- `diproses`
- `finishing`
- `selesai`
- `dibatalkan`

Status tambahan pada tahap finishing:

- `siap_diambil`

`siap_diambil` merupakan sub-status finishing, bukan tahapan utama yang berdiri sendiri.

Tahapan proses laundry pada detail layanan dapat mencakup:

- `menunggu`
- `pencucian`
- `pengeringan`
- `finishing`
- `selesai`

Tahapan yang tidak relevan terhadap jenis layanan dapat dilewati sesuai aturan sistem.

### 7.2 Status Antar-Jemput

Status tugas antar-jemput mengikuti aktivitas logistik, antara lain:

- `menunggu`
- `ditugaskan`
- `menuju_lokasi`
- `barang_diambil`
- `menuju_laundry`
- `pakaian_sampai_laundry`
- `selesai`

Status dapat berbeda sesuai jenis tugas, yaitu penjemputan atau pengantaran. Pembaruan status tugas kurir tidak secara otomatis menyelesaikan proses laundry.

## 8. Teknologi yang Digunakan

Teknologi utama yang digunakan dalam pengembangan sistem:

| Komponen | Teknologi |
|---|---|
| Backend | Laravel REST API |
| Autentikasi API | Laravel Sanctum |
| Frontend Dashboard | Vue.js |
| Build Tool | Vite |
| Landing Page | Nuxt |
| Database | MariaDB |
| Role & Permission | Spatie Laravel Permission |

Versi teknologi dan dependensi mengikuti konfigurasi aktual pada repository.

## 9. Batasan Sistem

Sistem berfokus pada digitalisasi operasional dan pencatatan keuangan dasar usaha laundry.

Hal-hal berikut tidak menjadi tujuan utama sistem:

- Aplikasi mobile native.
- Pelacakan GPS kurir secara real-time.
- Payment gateway otomatis, kecuali apabila diimplementasikan secara terpisah.
- Sistem inventaris bahan laundry yang kompleks.
- Sistem akuntansi perusahaan yang kompleks.
- Perhitungan laba per jenis layanan tanpa data alokasi biaya yang valid.

Pengembangan fitur tambahan harus mempertimbangkan kebutuhan operasional dan kompleksitas pengelolaan usaha.

## 10. Catatan Pengembangan dan Pemeliharaan

1. Backend merupakan sumber utama validasi data dan permission.
2. Frontend harus menyesuaikan tampilan dengan hak akses pengguna.
3. Perubahan status pesanan, proses laundry, pembayaran, dan antar-jemput harus mengikuti aturan masing-masing.
4. Setiap perubahan data penting harus tercatat sesuai mekanisme pencatatan sistem.
5. Perubahan struktur database harus mempertimbangkan data yang sudah ada.
6. API yang masih digunakan oleh bagian aplikasi lain harus mempertahankan kompatibilitasnya.
7. Dokumentasi harus diperbarui apabila terdapat perubahan perilaku sistem yang telah disetujui dan diimplementasikan.

---

**Dokumen:** Project Overview
**Produk:** Laundry Management System
**Jenis Dokumen:** Gambaran Umum Proyek
**Format:** Markdown (`.md`)
**Status Dokumen:** Draf revisi untuk ditinjau
