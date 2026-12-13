# User Acceptance Test (UAT) — Laundry Management Systemment System

## 1. Tujuan UAT

Memastikan sistem dapat digunakan oleh pemilik dan staf untuk menjalankan alur laundry sehari-hari. UAT dilakukan oleh pengguna peran terkait pada lingkungan demo/testing, bukan pada database operasional.

## 2. Skenario UAT

| ID | Pengguna | Skenario | Kriteria penerimaan |
|---|---|---|---|
| UAT-01 | Owner | Login dan melihat dashboard Owner | Dashboard dan menu sesuai hak Owner |
| UAT-02 | Admin | Login dan mengelola fungsi administrasi yang diizinkan | Admin tidak memperoleh akses Owner-only |
| UAT-03 | Karyawan | Membuat pesanan pelanggan | Data pelanggan/pesanan/detail layanan tersimpan benar |
| UAT-04 | Karyawan | Mencatat pembayaran/DP | Nominal, metode, dan sisa tagihan benar |
| UAT-05 | Karyawan | Memproses laundry | Status proses mengikuti alur operasional |
| UAT-06 | Karyawan | Mengajukan refund | Permintaan tercatat dan menunggu keputusan Owner |
| UAT-07 | Owner | Meninjau dan memproses refund | Approve/reject/pay/void sesuai permission dan status |
| UAT-08 | Owner | Melihat pemasukan, pengeluaran, dan laporan | Angka dapat ditelusuri ke transaksi sumber |
| UAT-09 | Kurir | Melihat tugas dan memperbarui status | Hanya tugas yang berhak diakses; urutan status valid |
| UAT-10 | Pelanggan | Membuka pelacakan publik | Status pesanan yang diizinkan dapat dilihat tanpa login |

## 3. Prosedur

1. Siapkan akun demo untuk Owner, Admin, Karyawan, dan Kurir.
2. Pastikan aplikasi menggunakan lingkungan testing/demo dan bukan database operasional.
3. Jalankan skenario sesuai role masing-masing.
4. Bandingkan hasil aktual dengan kriteria penerimaan.
5. Simpan screenshot atau rekaman response yang tidak memuat rahasia/kredensial.
6. Catat defect dan ulangi skenario setelah perbaikan.
7. Owner memberikan keputusan diterima/ditolak/diterima dengan catatan.

## 4. Lembar hasil UAT

Salin tabel ini untuk setiap sesi UAT.

| Field | Isi |
|---|---|
| Tanggal dan waktu | Belum diisi |
| Versi/commit aplikasi | Belum diisi |
| Lingkungan | Belum diisi |
| Nama penguji/peran | Belum diisi |
| Test ID | Belum diisi |
| Expected result | Belum diisi |
| Actual result | Belum diisi |
| Status | NOT RUN |
| Bukti | Belum ada |
| Catatan/bug ID | Belum diisi |

## 5. Keputusan penerimaan

| Keputusan | Keterangan |
|---|---|
| Diterima | Seluruh skenario wajib diterima dan tidak ada defect penghalang |
| Diterima dengan catatan | Ada catatan minor yang disetujui Owner beserta tindak lanjut |
| Ditolak | Ada defect penting atau alur bisnis belum sesuai |
