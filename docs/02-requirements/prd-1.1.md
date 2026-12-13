# PRODUCT REQUIREMENTS DOCUMENT (PRD)
# Laundry Management System

**Sistem Manajemen Operasional dan Keuangan Laundry Berbasis Web**

| Informasi | Detail |
|---|---|
| Nama Produk | Laundry Management System |
| Nama Dokumen | Product Requirements Document |
| Versi Dokumen | 1.1 (Draf Revisi) |
| Tanggal | 10 Desember 2026 |
| Platform | Web Application |
| Backend | Laravel REST API |
| Dashboard | Vue.js |
| Landing Page | Nuxt |
| Database | MariaDB |
| Pengguna Internal | Owner, Admin, Karyawan, Kurir |
| Status | Draf untuk ditinjau |

---

## Daftar Isi

1. Ringkasan Produk
2. Tujuan dan Ruang Lingkup
3. Aktor dan Hak Akses
4. Struktur Navigasi
5. Kebutuhan Fungsional
6. Alur Operasional
7. Aturan Bisnis
8. Kebutuhan UI/UX
9. Kebutuhan Integrasi Backend
10. Kebutuhan Nonfungsional
11. Acceptance Criteria
12. Batasan dan Hal di Luar Ruang Lingkup
13. Definition of Done
14. Catatan dan Hal yang Perlu Dikonfirmasi

---

## 1. Ringkasan Produk

Laundry Management System merupakan aplikasi berbasis web yang dikembangkan untuk membantu pengelolaan operasional dan pencatatan keuangan usaha laundry.

Sistem mendukung proses bisnis mulai dari penerimaan pakaian, pencatatan pelanggan dan pesanan, pengelolaan layanan, pembayaran, pengerjaan laundry, hingga penjemputan dan pengantaran pakaian.

Sistem juga menyediakan informasi operasional dan keuangan berdasarkan hak akses masing-masing pengguna.

Aplikasi terdiri dari dashboard internal untuk pengelolaan usaha dan landing page untuk menyediakan informasi serta layanan publik kepada pelanggan.

### 1.1 Permasalahan

Beberapa permasalahan yang ingin diselesaikan:

1. Pencatatan pesanan dan pembayaran yang masih berpotensi dilakukan secara manual.
2. Kesulitan memantau antrean dan tahapan pengerjaan laundry.
3. Kesulitan mengetahui status pembayaran setiap pesanan.
4. Pengelolaan tugas penjemputan dan pengantaran yang belum terstruktur.
5. Kesulitan memperoleh ringkasan pemasukan dan pengeluaran usaha.
6. Belum terpusatnya pengelolaan pengguna dan pembatasan akses sistem.

### 1.2 Tujuan Produk

- Mendigitalisasi proses operasional laundry.
- Meningkatkan ketertiban pencatatan pesanan dan pembayaran.
- Mempermudah pemantauan proses pengerjaan pakaian.
- Mempermudah pengelolaan tugas kurir.
- Menyediakan pencatatan pemasukan dan pengeluaran.
- Menyediakan pengelolaan pengguna berdasarkan role dan permission.
- Menyediakan pelacakan pesanan bagi pelanggan.

---

## 2. Tujuan dan Ruang Lingkup

### 2.1 Ruang Lingkup Sistem

Sistem dibagi menjadi tiga domain utama:

| Domain | Cakupan |
|---|---|
| Operasional | Pesanan, pelanggan, layanan, proses laundry, pembayaran, dan kurir. |
| Keuangan | Pemasukan, pengeluaran, akun kas, transfer kas, refund, dan laporan keuangan. |
| Administrasi | Pengguna, role, permission, persetujuan, dan pengaturan sistem. |

### 2.2 Modul Utama

| Modul | Kebutuhan |
|---|---|
| Authentication | Login, logout, dan profil pengguna. |
| Dashboard | Ringkasan aktivitas berdasarkan role. |
| Pelanggan | Pengelolaan data pelanggan sesuai hak akses. |
| Layanan | Pengelolaan katalog layanan dan harga. |
| Pesanan | Pembuatan dan pengelolaan nota laundry. |
| Proses Laundry | Pemantauan tahapan pengerjaan pakaian. |
| Pembayaran | Pencatatan pembayaran dan pelunasan pesanan. |
| Kurir | Pengelolaan penjemputan dan pengantaran. |
| Pemasukan | Pencatatan dan pemantauan uang masuk dari pembayaran laundry. |
| Pengeluaran | Pencatatan pengeluaran usaha. |
| Refund | Pengajuan, persetujuan, dan pembayaran pengembalian dana. |
| Laporan | Penyajian ringkasan informasi operasional dan keuangan. |
| Manajemen Pengguna | Pengelolaan akun pengguna. |
| Role & Permission | Pengelolaan hak akses pengguna. |
| Persetujuan | Pengelolaan permintaan yang membutuhkan persetujuan. |
| Pengaturan Sistem | Pengelolaan konfigurasi sistem sesuai permission. |
| Public Tracking | Pelacakan status pesanan oleh pelanggan. |

---

## 3. Aktor dan Hak Akses

Sistem memiliki empat role internal. Setiap role memiliki kewenangan berbeda sesuai kebutuhan operasional.

Backend merupakan sumber utama validasi hak akses. Menyembunyikan menu pada frontend tidak cukup untuk mengamankan suatu fitur.

### 3.1 Owner

Owner merupakan pemilik usaha yang bertanggung jawab memantau kegiatan operasional dan keuangan.

Kebutuhan akses:

- Melihat dashboard operasional dan keuangan.
- Melihat pesanan dan informasi pelanggan sesuai kebijakan akses.
- Melihat proses laundry dalam mode baca saja.
- Mengakses informasi pemasukan.
- Mengelola pengeluaran.
- Mengakses dan memproses refund.
- Melihat laporan keuangan dan operasional.
- Mengelola pengguna, role, dan permission sesuai kewenangan.
- Mengakses pengaturan sistem sesuai permission.

Owner tidak diperbolehkan mengubah tahapan proses laundry maupun menjalankan perubahan status tugas kurir.

### 3.2 Admin

Admin membantu pengelolaan administrasi dan operasional usaha.

Kebutuhan akses:

- Melihat dashboard sesuai hak akses.
- Mengelola administrasi pengguna sesuai permission.
- Melihat pesanan dan informasi operasional sesuai permission.
- Melihat proses laundry dalam mode baca saja.
- Mengelola fungsi administrasi yang diizinkan.
- Membantu proses verifikasi permintaan antar-jemput apabila diberikan permission.

Admin tidak memiliki akses untuk mengelola pengeluaran dan refund.

### 3.3 Karyawan

Karyawan menjalankan kegiatan operasional harian.

Kebutuhan akses:

- Melihat dan mengelola data pelanggan.
- Membuat dan mengelola pesanan sesuai aturan.
- Mencatat pembayaran pelanggan.
- Memperbarui tahapan proses laundry.
- Melihat antrean pengerjaan.
- Mengajukan permintaan refund kepada Owner.
- Menjalankan aktivitas operasional sesuai permission.

### 3.4 Kurir

Kurir bertanggung jawab atas kegiatan penjemputan dan pengantaran.

Kebutuhan akses:

- Melihat tugas yang ditugaskan kepadanya.
- Menerima tugas sesuai mekanisme sistem.
- Memperbarui status perjalanan.
- Mengonfirmasi penjemputan atau pengantaran.
- Menyelesaikan tugas yang ditugaskan kepadanya.
- Melihat informasi pelanggan yang diperlukan untuk menjalankan tugas.

Kurir tidak memiliki akses ke pengelolaan pesanan, pembayaran, dan keuangan.

### 3.5 Matriks Hak Akses

Matriks berikut merupakan kebutuhan akses yang harus dipenuhi sistem.

| Fitur | Owner | Admin | Karyawan | Kurir |
|---|---|---|---|---|
| Dashboard | Ya | Ya | Ya | Ya |
| Menu pelanggan | Tidak | Tidak | Ya | Tidak |
| Pesanan | Sesuai permission | Sesuai permission | Ya | Tidak |
| Proses laundry | Baca saja | Baca saja | Kelola | Tidak |
| Pembayaran pelanggan | Sesuai permission | Sesuai permission | Ya | Tidak |
| Pemasukan | Ya | Sesuai permission | Tidak | Tidak |
| Pengeluaran | Kelola | Tidak | Tidak | Tidak |
| Refund | Lihat, setujui, bayar | Tidak | Ajukan | Tidak |
| Tugas kurir | Baca saja | Baca saja | Sesuai permission | Tugas sendiri |
| Perubahan status kurir | Tidak | Tidak | Sesuai permission | Tugas sendiri |
| Pengguna | Sesuai permission | Sesuai permission | Tidak | Tidak |
| Role & Permission | Sesuai permission | Sesuai permission | Tidak | Tidak |
| Pengaturan sistem | Sesuai permission | Sesuai permission | Tidak | Tidak |

**Ketentuan:**

1. Hak akses harus diperiksa pada backend untuk setiap endpoint.
2. Frontend menyesuaikan menu dan aksi berdasarkan permission pengguna.
3. Owner dan Admin tidak boleh melakukan mutasi proses laundry.
4. Owner dan Admin tidak boleh mengubah status tugas kurir.
5. Admin tidak boleh mengakses pengeluaran maupun refund.
6. Karyawan dapat mengajukan refund, tetapi tidak menyetujui atau membayarnya.
7. Owner dapat menyetujui dan membayar refund, tetapi tidak mengajukan refund untuk dirinya sendiri.
8. Kurir hanya dapat mengakses tugas yang menjadi tanggung jawabnya.

---

## 4. Struktur Navigasi

Navigasi dashboard dikelompokkan ke dalam tiga domain utama.

### 4.1 Operasional

- Dashboard
- Pesanan
- Pembayaran
- Pelanggan
- Proses Laundry
- Kurir

### 4.2 Keuangan

- Dashboard Keuangan
- Pemasukan
- Pengeluaran
- Akun Kas
- Transfer Kas
- Pembayaran Pengeluaran
- Refund
- Rekonsiliasi
- Laba Rugi
- Arus Kas
- Laporan

### 4.3 Administrasi

- Pengguna
- Role & Permission
- Persetujuan
- Pengaturan Sistem

Menu yang ditampilkan harus mengikuti permission pengguna. Pengguna tidak boleh memperoleh akses hanya karena mengetahui URL halaman.

**Catatan:** Daftar navigasi merupakan struktur kebutuhan produk. Visibilitas dan aksi setiap menu tetap ditentukan oleh permission serta ketersediaan fitur backend.

---

## 5. Kebutuhan Fungsional

### 5.1 Authentication

Sistem harus menyediakan:

- Login menggunakan kredensial yang didukung backend.
- Logout.
- Pengambilan informasi profil pengguna.
- Pengambilan role dan permission pengguna.
- Penanganan sesi autentikasi.
- Pembatasan akses halaman internal bagi pengguna yang belum login.

Sistem harus menampilkan pesan yang sesuai ketika autentikasi gagal atau sesi tidak lagi valid.

### 5.2 Dashboard

Dashboard menampilkan ringkasan berdasarkan role pengguna.

Informasi operasional dapat mencakup:

- Jumlah pesanan.
- Pesanan menunggu.
- Pesanan dalam proses.
- Pesanan finishing.
- Pesanan selesai.
- Pesanan belum lunas.
- Permintaan antar-jemput.
- Aktivitas terbaru.

Dashboard keuangan dapat menampilkan informasi pemasukan dan pengeluaran berdasarkan data yang tersedia dan permission pengguna.

Dashboard Karyawan harus memprioritaskan antrean serta pekerjaan operasional.

Dashboard Kurir harus memprioritaskan tugas aktif dan riwayat tugas miliknya.

### 5.3 Pelanggan

Sistem menyediakan pengelolaan data pelanggan untuk role yang memiliki permission.

Data pelanggan dapat mencakup:

- Nama pelanggan.
- Nomor telepon.
- Alamat.
- Informasi tambahan yang diperlukan.

Kebutuhan fungsi:

- Menampilkan daftar pelanggan.
- Mencari pelanggan.
- Melihat detail pelanggan.
- Menambah pelanggan.
- Mengubah data pelanggan.
- Menghapus pelanggan sesuai aturan dan permission.

Menu pelanggan tidak ditampilkan untuk Owner dan Admin sesuai kebijakan akses yang ditetapkan.

### 5.4 Layanan

Sistem menyediakan pengelolaan katalog layanan laundry.

Jenis layanan:

- Kiloan.
- Satuan.

Informasi layanan dapat mencakup:

- Nama layanan.
- Jenis layanan.
- Harga.
- Satuan harga.
- Estimasi pengerjaan.
- Status aktif.
- Ketentuan finishing.

Harga dan konfigurasi layanan harus berasal dari backend, bukan ditanamkan secara permanen pada frontend.

Ketentuan waktu layanan:

| Jenis Layanan | Estimasi |
|---|---|
| Reguler | 48–72 jam |
| Express 1 Hari | 24 jam |
| Express 4 Jam | 4 jam |

Express 4 Jam hanya berlaku untuk layanan kiloan dengan biaya Rp15.000/kg.

Frontend harus mengikuti aturan layanan dan perhitungan yang diberikan backend.

### 5.5 Pesanan

Sistem harus menyediakan pengelolaan pesanan laundry.

Informasi pesanan dapat mencakup:

- Kode pesanan atau nomor nota.
- Data pelanggan.
- Layanan.
- Berat atau jumlah item.
- Tanggal masuk.
- Estimasi selesai.
- Total harga.
- Diskon jika tersedia.
- Total pembayaran.
- Sisa pembayaran.
- Status pesanan.
- Status pembayaran.

Kebutuhan fungsi:

1. Membuat pesanan.
2. Melihat daftar pesanan.
3. Mencari pesanan.
4. Memfilter pesanan.
5. Melihat detail pesanan.
6. Mengubah data pesanan sesuai aturan.
7. Melihat riwayat perubahan.
8. Mencetak nota.
9. Melihat informasi pembayaran dan proses laundry.

**Aturan nota:**

- Satu nota hanya boleh memiliki satu layanan.
- Jika pelanggan memesan dua layanan berbeda, masing-masing dibuat sebagai nota terpisah.
- Layanan kiloan menggunakan berat.
- Layanan satuan menggunakan jumlah item.
- Pesanan dibuat setelah pakaian diterima oleh pihak laundry dan proses penerimaan dilakukan.

### 5.6 Proses Laundry

Sistem harus menyediakan pemantauan dan pembaruan tahapan pengerjaan laundry.

Status utama pesanan:

| Status | Keterangan |
|---|---|
| `menunggu` | Pesanan telah diterima dan menunggu pengerjaan. |
| `diproses` | Pesanan sedang menjalani proses pengerjaan. |
| `finishing` | Pesanan berada pada tahap penyelesaian akhir. |
| `selesai` | Pesanan telah diselesaikan dan diserahkan kepada pelanggan. |
| `dibatalkan` | Pesanan dibatalkan sesuai ketentuan. |

Status tambahan:

- `siap_diambil` merupakan sub-status pada tahap `finishing`.

Sistem harus menyediakan:

- Tampilan antrean laundry.
- Detail tahapan pengerjaan.
- Pembaruan status oleh pengguna yang memiliki permission.
- Riwayat perubahan status.
- Tampilan timeline pengerjaan.

Owner dan Admin hanya dapat melihat informasi proses laundry tanpa melakukan perubahan.

### 5.7 Pembayaran Pelanggan

Sistem harus mendukung pembayaran secara bertahap.

Kebutuhan fungsi:

- Mencatat pembayaran awal atau DP.
- Mencatat pembayaran tambahan.
- Mencatat pelunasan.
- Melihat riwayat pembayaran.
- Melihat total tagihan.
- Melihat jumlah pembayaran yang berhasil.
- Melihat sisa tagihan.

Status pembayaran:

| Status | Keterangan |
|---|---|
| Belum Dibayar | Belum terdapat pembayaran valid. |
| Belum Lunas | Terdapat pembayaran, tetapi masih ada sisa tagihan. |
| Lunas | Pembayaran valid telah memenuhi total tagihan. |

Ketentuan:

1. Pembayaran tidak boleh melebihi sisa tagihan.
2. Perhitungan status pembayaran berdasarkan transaksi yang valid.
3. Pembayaran yang dibatalkan atau void tidak dihitung sebagai pembayaran berhasil.
4. Status pembayaran terpisah dari status proses laundry.
5. Setiap pembayaran memiliki nominal, metode, tanggal, dan status transaksi.

### 5.8 Pemasukan

Sistem menyediakan pencatatan dan pemantauan uang masuk dari aktivitas pembayaran layanan laundry.

Kebutuhan fungsi:

- Melihat daftar pemasukan.
- Melihat detail transaksi.
- Melakukan pencarian dan filter.
- Melihat ringkasan pemasukan berdasarkan periode.
- Melihat informasi metode pembayaran.
- Menyediakan ekspor apabila didukung backend.

Data pemasukan harus bersumber dari transaksi pembayaran yang valid.

Pencatatan pemasukan harus dibedakan dari status pengerjaan laundry dan tidak boleh menghitung transaksi yang void sebagai pemasukan valid.

### 5.9 Pengeluaran

Sistem menyediakan pencatatan pengeluaran usaha.

Kebutuhan fungsi:

- Menampilkan daftar pengeluaran.
- Menambahkan pengeluaran.
- Mengubah pengeluaran sesuai aturan.
- Melihat detail pengeluaran.
- Mencatat kategori, nominal, tanggal, dan keterangan.
- Mencatat status pembayaran pengeluaran.
- Menampilkan riwayat transaksi.

Pengelolaan pengeluaran hanya dapat dilakukan oleh Owner.

Pencatatan pengeluaran harus ditampilkan secara terpisah dari pemasukan laundry. Pengeluaran tidak boleh mengubah atau mengurangi catatan transaksi pemasukan secara langsung.

### 5.10 Refund

Sistem menyediakan proses pengajuan dan pengelolaan pengembalian dana pelanggan.

Alur kebutuhan:

1. Karyawan mengajukan permintaan refund.
2. Owner melihat detail permintaan.
3. Owner menyetujui atau menolak permintaan.
4. Jika disetujui, Owner memproses pembayaran refund.
5. Sistem mencatat status dan riwayat refund.

Ketentuan:

- Karyawan hanya memiliki kewenangan mengajukan refund.
- Owner memiliki kewenangan melihat, menyetujui, dan membayar refund.
- Admin dan Kurir tidak memiliki akses refund.
- Persetujuan refund tidak otomatis berarti uang telah dibayarkan.
- Status persetujuan dan status pembayaran refund harus dibedakan.
- Setiap tindakan refund harus tercatat.

### 5.11 Kurir dan Antar-Jemput

Sistem menyediakan pengelolaan permintaan penjemputan dan pengantaran.

Informasi tugas:

- Nomor tugas.
- Kode pesanan apabila terkait pesanan.
- Nama pelanggan.
- Nomor kontak.
- Alamat.
- Jenis tugas.
- Kurir yang ditugaskan.
- Catatan.
- Status tugas.
- Riwayat aktivitas.

Alur status tugas:

1. `menunggu`
2. `ditugaskan`
3. `menuju_lokasi`
4. `barang_diambil`
5. `menuju_laundry`
6. `pakaian_sampai_laundry`
7. `selesai`

Jenis tugas penjemputan dan pengantaran dapat memiliki aktivitas yang berbeda sesuai kebutuhan operasional.

Ketentuan:

- Permintaan dapat dibuat sebelum kurir ditugaskan.
- Penugasan kurir dilakukan oleh pengguna yang memiliki permission.
- Kurir hanya dapat mengakses tugas miliknya.
- Perubahan status harus mengikuti urutan dan aturan backend.
- Riwayat perubahan tugas harus tersedia.
- Penyelesaian tugas kurir tidak otomatis menyelesaikan pesanan laundry.
- Owner dan Admin hanya dapat melihat informasi tugas tanpa mengubah status.

### 5.12 Akun Kas dan Transfer Kas

Jika modul ini digunakan, sistem harus menyediakan:

- Informasi akun kas yang tersedia.
- Saldo berdasarkan transaksi yang tercatat.
- Riwayat perpindahan dana.
- Pencatatan transfer antar-akun.
- Detail sumber dan tujuan transfer.

Transfer antar-akun tidak boleh dihitung sebagai pemasukan atau pengeluaran usaha.

### 5.13 Laporan

Sistem menyediakan laporan berdasarkan data yang tersedia.

Laporan dapat mencakup:

- Ringkasan pemasukan.
- Ringkasan pengeluaran.
- Riwayat pembayaran.
- Pesanan berdasarkan status.
- Pesanan berdasarkan layanan.
- Pembayaran yang belum lunas.
- Aktivitas antar-jemput.
- Ringkasan keuangan berdasarkan periode.

Kebutuhan tambahan:

- Filter berdasarkan tanggal.
- Filter berdasarkan status jika relevan.
- Tampilan ringkasan dan detail.
- Ekspor laporan apabila didukung backend.

### 5.14 Manajemen Pengguna

Sistem menyediakan pengelolaan akun pengguna.

Kebutuhan fungsi:

- Melihat daftar pengguna.
- Menambah pengguna.
- Mengubah informasi pengguna.
- Mengaktifkan atau menonaktifkan pengguna.
- Mengelola role sesuai permission.
- Mengatur ulang password sesuai kemampuan backend.

Role utama:

- Owner.
- Admin.
- Karyawan.
- Kurir.

### 5.15 Role & Permission

Sistem harus menyediakan pengelolaan role dan permission.

Kebutuhan fungsi:

- Melihat daftar role.
- Melihat permission.
- Melihat hubungan role dengan permission.
- Mengubah permission role sesuai kewenangan.
- Menyimpan perubahan.
- Menampilkan hasil perubahan secara konsisten.
- Menolak tindakan yang tidak diizinkan.

Backend harus menjadi sumber validasi utama untuk seluruh permission.

Perubahan permission tidak boleh hanya mengubah tampilan frontend tanpa memperbarui otorisasi backend.

### 5.16 Persetujuan

Sistem menyediakan mekanisme persetujuan untuk aktivitas yang membutuhkan keputusan pengguna dengan kewenangan lebih tinggi.

Salah satu proses yang menggunakan mekanisme ini adalah pengajuan refund oleh Karyawan kepada Owner.

Setiap permintaan persetujuan harus memiliki:

- Identitas pengaju.
- Jenis permintaan.
- Informasi objek yang diajukan.
- Status permintaan.
- Identitas pemberi keputusan.
- Waktu pengajuan dan keputusan.
- Catatan apabila diperlukan.

### 5.17 Pengaturan Sistem

Sistem menyediakan pengaturan global yang dapat diakses pengguna dengan permission terkait.

Pengaturan dapat mencakup identitas aplikasi dan konfigurasi operasional yang memang disediakan backend.

Perubahan pengaturan harus divalidasi dan disimpan melalui backend.

### 5.18 Public Tracking dan Landing Page

Landing page menyediakan informasi publik dan fungsi yang dapat digunakan pelanggan.

Kebutuhan fungsi:

- Menampilkan identitas Laundry Management System.
- Menampilkan informasi layanan yang dipublikasikan.
- Menyediakan formulir permintaan antar-jemput apabila tersedia.
- Menyediakan halaman pelacakan pesanan.
- Memvalidasi kode pesanan.
- Menampilkan informasi status yang aman untuk diakses publik.

Informasi internal, data keuangan, dan informasi pengguna internal tidak boleh ditampilkan pada halaman publik.

---

## 6. Alur Operasional

### 6.1 Alur Pesanan

1. Pelanggan menyerahkan pakaian kepada pihak laundry.
2. Pihak laundry menerima dan memeriksa pakaian.
3. Berat atau jumlah item ditentukan.
4. Karyawan memilih pelanggan dan layanan.
5. Karyawan membuat pesanan.
6. Sistem menghasilkan kode pesanan atau nota.
7. Pelanggan melakukan pembayaran sesuai kesepakatan.
8. Pakaian diproses sesuai tahapan layanan.
9. Karyawan memperbarui status pengerjaan.
10. Pakaian disiapkan untuk diserahkan kepada pelanggan.
11. Pesanan dinyatakan selesai setelah pakaian diterima pelanggan.

### 6.2 Alur Pembayaran

1. Karyawan membuka detail pesanan.
2. Sistem menampilkan total tagihan dan sisa pembayaran.
3. Karyawan mencatat pembayaran.
4. Backend memvalidasi nominal dan metode pembayaran.
5. Sistem menyimpan transaksi.
6. Status pembayaran diperbarui berdasarkan akumulasi transaksi valid.

### 6.3 Alur Antar-Jemput

1. Permintaan penjemputan atau pengantaran dibuat.
2. Permintaan diverifikasi apabila diperlukan.
3. Kurir ditugaskan.
4. Kurir menjalankan aktivitas sesuai jenis tugas.
5. Kurir memperbarui status tugas.
6. Sistem menyimpan riwayat aktivitas.
7. Tugas dinyatakan selesai setelah aktivitas logistik selesai.

### 6.4 Alur Refund

1. Karyawan mengajukan refund.
2. Sistem menyimpan permintaan.
3. Owner memeriksa permintaan.
4. Owner menyetujui atau menolak.
5. Jika disetujui, Owner memproses pembayaran.
6. Sistem mencatat pembayaran refund secara terpisah dari persetujuannya.

### 6.5 Pemisahan Status

Sistem harus membedakan empat kelompok status:

| Kelompok | Menjelaskan |
|---|---|
| Status Pesanan | Kondisi keseluruhan pesanan. |
| Status Proses Laundry | Tahapan pengerjaan pakaian. |
| Status Pembayaran | Kondisi pelunasan tagihan. |
| Status Antar-Jemput | Kondisi aktivitas penjemputan atau pengantaran. |

Perubahan pada satu kelompok status tidak boleh secara otomatis mengubah kelompok status lain tanpa aturan bisnis yang telah ditetapkan.

---

## 7. Aturan Bisnis

Aturan berikut wajib menjadi acuan implementasi.

### 7.1 Pesanan dan Layanan

1. Satu nota hanya memiliki satu layanan.
2. Layanan kiloan menggunakan berat.
3. Layanan satuan menggunakan jumlah item.
4. Pesanan dibuat setelah pakaian diterima oleh pihak laundry.
5. Harga dan konfigurasi layanan berasal dari backend.
6. Express 4 Jam hanya berlaku untuk layanan kiloan.
7. Biaya Express 4 Jam adalah Rp15.000/kg.
8. Reguler memiliki estimasi 48–72 jam.
9. Express 1 Hari memiliki estimasi 24 jam.

### 7.2 Status Pesanan

1. Status utama mengikuti alur `menunggu`, `diproses`, `finishing`, dan `selesai`.
2. Pembatalan hanya diperbolehkan ketika pesanan masih `menunggu`.
3. `siap_diambil` merupakan sub-status finishing.
4. Pesanan dinyatakan `selesai` setelah pakaian diterima pelanggan.
5. Owner dan Admin tidak boleh mengubah status proses laundry.

### 7.3 Pembayaran

1. Pembayaran dapat dilakukan secara bertahap.
2. Pembayaran tidak boleh melebihi sisa tagihan.
3. Hanya transaksi pembayaran valid yang dihitung.
4. Transaksi void tidak dihitung sebagai pembayaran berhasil.
5. Status pembayaran tidak mengubah status proses laundry secara otomatis.

### 7.4 Keuangan

1. Pemasukan dicatat berdasarkan transaksi pembayaran laundry yang valid.
2. Pengeluaran dicatat secara terpisah.
3. Transfer antar-akun bukan pemasukan atau pengeluaran usaha.
4. Refund harus dibedakan antara persetujuan dan pembayaran.
5. Sistem tidak boleh mengubah catatan pemasukan hanya karena terdapat pencatatan pengeluaran.
6. Fitur saldo awal dan anggaran awal tidak menjadi kebutuhan wajib pada ruang lingkup sederhana saat ini.

### 7.5 Antar-Jemput

1. Tugas penjemputan dan pengantaran merupakan aktivitas logistik.
2. Kurir hanya dapat mengakses tugas miliknya.
3. Perubahan status harus mengikuti aturan backend.
4. Riwayat aktivitas harus tersimpan.
5. Status tugas kurir tidak otomatis menyelesaikan pesanan laundry.

### 7.6 Hak Akses

1. Backend harus memvalidasi permission.
2. Frontend harus menyesuaikan menu dan aksi.
3. Pengguna yang tidak memiliki permission harus menerima penolakan akses.
4. Owner dan Admin hanya dapat melihat proses laundry.
5. Admin dan Kurir tidak dapat mengakses refund.
6. Karyawan hanya dapat mengajukan refund.
7. Owner bertanggung jawab atas persetujuan dan pembayaran refund.

---

## 8. Kebutuhan UI/UX

### 8.1 Prinsip Desain

Antarmuka harus:

- Mudah dipahami.
- Konsisten antarhalaman.
- Responsif untuk desktop, tablet, dan mobile.
- Mengutamakan keterbacaan informasi.
- Memiliki navigasi yang jelas.
- Menampilkan informasi sesuai role dan permission.
- Menghindari animasi yang tidak diperlukan.

### 8.2 Komponen Antarmuka

Komponen umum yang diperlukan:

- Sidebar.
- Navbar atau header.
- Breadcrumb.
- Dashboard card.
- Tabel data.
- Pencarian dan filter.
- Pagination.
- Form input.
- Modal dan drawer.
- Confirmation dialog.
- Status badge.
- Timeline.
- Toast notification.
- Loading state.
- Empty state.
- Error state.

### 8.3 Kondisi Antarmuka

Setiap halaman yang mengambil data dari backend harus menangani:

1. Loading ketika data sedang dimuat.
2. Empty state ketika data belum tersedia.
3. Error state ketika permintaan gagal.
4. Success state setelah tindakan berhasil.
5. Validation error ketika input tidak sesuai.
6. Forbidden state ketika pengguna tidak memiliki izin.

### 8.4 Responsivitas

- Dashboard desktop menggunakan navigasi sidebar.
- Perangkat mobile menggunakan drawer atau navigasi yang sesuai.
- Tampilan Kurir harus sederhana dan mudah digunakan melalui perangkat mobile.
- Tabel data harus tetap dapat digunakan pada layar kecil.

---

## 9. Kebutuhan Integrasi Backend

### 9.1 Prinsip Integrasi

Laravel REST API merupakan sumber utama data dan validasi sistem.

Frontend tidak boleh menganggap data lokal sebagai sumber kebenaran untuk:

- Harga layanan.
- Total tagihan.
- Status transaksi.
- Status pesanan.
- Status pengerjaan.
- Permission.
- Penugasan kurir.
- Hasil persetujuan.

### 9.2 Penanganan HTTP Response

| HTTP Status | Penanganan |
|---|---|
| 200 | Permintaan berhasil. |
| 201 | Data berhasil dibuat. |
| 401 | Sesi tidak valid atau pengguna belum login. |
| 403 | Pengguna tidak memiliki izin. |
| 404 | Data atau resource tidak ditemukan. |
| 422 | Validasi input gagal. |
| 500 | Terjadi kesalahan server. |

### 9.3 Kontrak API

Integrasi harus mengikuti kontrak backend untuk:

- Endpoint.
- HTTP method.
- Request payload.
- Response payload.
- Format autentikasi.
- Pagination.
- Filter dan pencarian.
- Validasi.
- Error response.
- Permission.

Nama endpoint dan field tidak boleh dibuat berdasarkan asumsi frontend.

### 9.4 Kompatibilitas API

Perubahan antarmuka tidak boleh menyebabkan kerusakan pada API yang masih digunakan oleh bagian aplikasi lain.

Jika terdapat perubahan kontrak API, perubahan harus dikoordinasikan dan diuji bersama.

---

## 10. Kebutuhan Nonfungsional

### 10.1 Keamanan

- Password harus ditangani secara aman oleh backend.
- Endpoint internal harus membutuhkan autentikasi.
- Permission harus divalidasi di backend.
- Data publik tidak boleh mengekspos informasi internal.
- Aksi penting harus tercatat melalui mekanisme audit yang tersedia.
- Akses data harus dibatasi sesuai kewenangan pengguna.

### 10.2 Integritas Data

- Transaksi pembayaran harus memiliki pencatatan yang konsisten.
- Perubahan status harus mengikuti aturan bisnis.
- Data pesanan tidak boleh berubah tanpa validasi.
- Riwayat transaksi dan aktivitas penting harus dapat ditelusuri.
- Perubahan database harus mempertimbangkan data yang sudah ada.

### 10.3 Kinerja

- Halaman harus memuat data secara efisien.
- Daftar data menggunakan pagination backend apabila tersedia.
- Pencarian dan filter tidak boleh membebani frontend dengan memuat seluruh data tanpa kebutuhan.
- Komponen antarmuka harus menghindari pemrosesan yang tidak diperlukan.

### 10.4 Maintainability

- Kode harus memiliki pemisahan tanggung jawab yang jelas.
- Komponen yang digunakan berulang sebaiknya dibuat reusable.
- Integrasi API dipisahkan dari komponen tampilan.
- Perubahan aturan bisnis harus disertai pembaruan dokumentasi dan pengujian.

---

## 11. Acceptance Criteria

| ID | Kriteria Penerimaan | Prioritas |
|---|---|---|
| AC-01 | Pengguna dapat login dan logout sesuai mekanisme backend. | Must |
| AC-02 | Menu dan aksi menyesuaikan role serta permission. | Must |
| AC-03 | Backend menolak akses yang tidak diizinkan. | Must |
| AC-04 | Pengelolaan pelanggan berjalan sesuai permission. | Must |
| AC-05 | Sistem mendukung layanan kiloan dan satuan. | Must |
| AC-06 | Satu nota hanya memiliki satu layanan. | Must |
| AC-07 | Express 4 Jam hanya tersedia untuk layanan kiloan. | Must |
| AC-08 | Pesanan dapat dibuat dan ditampilkan dengan benar. | Must |
| AC-09 | Status proses laundry dapat dipantau dan diperbarui oleh role yang berwenang. | Must |
| AC-10 | Owner dan Admin tidak dapat melakukan mutasi proses laundry. | Must |
| AC-11 | Pembayaran bertahap dapat dicatat dengan benar. | Must |
| AC-12 | Sistem dapat menghitung sisa pembayaran secara akurat. | Must |
| AC-13 | Status pembayaran dan status laundry ditampilkan secara terpisah. | Must |
| AC-14 | Permintaan dan penugasan kurir dapat dikelola. | Must |
| AC-15 | Kurir hanya dapat memperbarui tugas miliknya. | Must |
| AC-16 | Riwayat perubahan tugas kurir tersedia. | Must |
| AC-17 | Pemasukan dan pengeluaran dicatat secara terpisah. | Must |
| AC-18 | Admin tidak dapat mengelola pengeluaran dan refund. | Must |
| AC-19 | Karyawan dapat mengajukan refund. | Must |
| AC-20 | Owner dapat menyetujui dan memproses pembayaran refund. | Must |
| AC-21 | Manajemen pengguna dan permission berjalan sesuai kewenangan. | Must |
| AC-22 | Dashboard menampilkan data sesuai hak akses. | Must |
| AC-23 | Halaman publik dapat menampilkan pelacakan pesanan yang valid. | Must |
| AC-24 | Halaman menangani loading, empty, error, dan validation state. | Must |
| AC-25 | Aplikasi dapat digunakan pada desktop dan perangkat mobile. | Must |
| AC-26 | Laporan dapat ditampilkan dan difilter sesuai kemampuan backend. | Should |

---

## 12. Batasan dan Hal di Luar Ruang Lingkup

Fokus utama sistem adalah pengelolaan operasional dan pencatatan keuangan usaha laundry.

Hal-hal berikut tidak menjadi kebutuhan wajib pada ruang lingkup saat ini:

- Aplikasi mobile native.
- Pelacakan GPS kurir secara real-time.
- Payment gateway otomatis.
- Notifikasi WhatsApp otomatis.
- Inventaris bahan laundry yang kompleks.
- Sistem akuntansi perusahaan yang kompleks.
- Perhitungan laba per jenis layanan tanpa alokasi biaya yang valid.
- Pengelolaan saldo awal yang kompleks.
- Penganggaran awal yang kompleks.

Fitur tambahan dapat dipertimbangkan apabila terdapat kebutuhan operasional yang jelas.

---

## 13. Definition of Done

Sebuah fitur dinyatakan selesai apabila:

1. Fungsi berjalan sesuai kebutuhan yang disepakati.
2. Integrasi backend berhasil.
3. Validasi input berjalan.
4. Permission frontend dan backend sesuai.
5. Tidak terdapat data dummy permanen untuk menggantikan data sistem.
6. Loading, empty, dan error state tersedia.
7. Perubahan data tersimpan melalui backend.
8. Aturan bisnis telah diuji.
9. Tidak menyebabkan kerusakan pada fitur lain.
10. Tampilan dapat digunakan pada desktop dan mobile.
11. Pengujian yang relevan berhasil.
12. Dokumentasi diperbarui jika terdapat perubahan perilaku sistem.

---

## 14. Catatan dan Hal yang Perlu Dikonfirmasi

Bagian ini memuat hal yang masih memerlukan verifikasi sebelum PRD ditetapkan sebagai dokumen final.

| No. | Hal yang Perlu Dikonfirmasi | Keterangan |
|---|---|---|
| 1 | Metode login | Pastikan apakah login menggunakan email, username, atau keduanya. |
| 2 | Pengelolaan layanan | Pastikan role yang boleh menambah dan mengubah layanan. |
| 3 | Pengelolaan pembayaran | Pastikan batas akses Owner dan Admin untuk pencatatan serta pembatalan transaksi. |
| 4 | Akun kas dan transfer | Pastikan seluruh fungsi ini tetap menjadi kebutuhan operasional. |
| 5 | Rekonsiliasi | Pastikan cakupan dan tujuan rekonsiliasi yang digunakan. |
| 6 | Laporan laba rugi dan arus kas | Pastikan perhitungan yang ditampilkan sesuai data yang benar-benar tersedia. |
| 7 | Persetujuan | Pastikan apakah mekanisme persetujuan digunakan hanya untuk refund atau juga aktivitas lain. |
| 8 | Public Tracking | Pastikan informasi pesanan apa saja yang boleh ditampilkan kepada pelanggan. |
| 9 | Pengaturan sistem | Pastikan pengaturan apa saja yang dapat diubah Owner dan Admin. |
| 10 | Perubahan dan pembatalan pesanan | Pastikan aturan perubahan data setelah pesanan mulai diproses. |

Catatan ini harus diselesaikan melalui pemeriksaan kebutuhan bisnis dan implementasi backend. Jangan menganggap hal yang belum dikonfirmasi sebagai fitur yang sudah tersedia.

---

**Laundry Management System — PRODUCT REQUIREMENTS DOCUMENT**

**Versi:** 1.1 (Draf Revisi)

**Format:** Markdown (`.md`)

**Status:** Menunggu pemeriksaan dan persetujuan.
