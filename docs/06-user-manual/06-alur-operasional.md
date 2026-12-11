# 6. Alur Operasional Laundry

Bagian ini menyatukan alur lintas role. Detail tombol dapat berbeda sesuai permission dan versi aplikasi.

## 6.1 Penerimaan barang dan pembuatan nota
1. Pelanggan datang atau mengajukan permintaan penjemputan.
2. Jika barang diterima di outlet, petugas memeriksa barang dan melakukan penimbangan.
3. Karyawan mencatat pelanggan, layanan, berat/jumlah, catatan, dan diskon yang diizinkan.
4. Sistem menghitung total dan membuat nomor nota.
5. Karyawan menginformasikan nomor nota kepada pelanggan.

Pesanan dicatat saat laundry menerima barang; jangan membuat transaksi fiktif sebelum barang diterima.

## 6.2 Pembayaran
- Pelanggan dapat membayar sesuai opsi pembayaran yang disediakan.
- Pembayaran awal/DP dicatat sebagai pembayaran yang diterima, tetapi tidak otomatis berarti pendapatan jasa sudah diakui.
- Sisa tagihan harus dipantau melalui detail pesanan.
- Pastikan metode, nominal, dan bukti pembayaran benar.

## 6.3 Pengerjaan
Status pesanan utama:
`menunggu → diproses → finishing → selesai`

Sub-status `siap_diambil` menandakan pakaian siap diserahkan pada tahap finishing. Pembaruan status harus menggambarkan kondisi nyata pekerjaan.

## 6.4 Antar-jemput
Permintaan penjemputan dari landing page dapat masuk untuk diverifikasi oleh petugas berwenang. Setelah diverifikasi, tugas dapat ditugaskan kepada Kurir. Kurir memperbarui status perjalanan sesuai proses.

Untuk pesanan yang sudah siap diambil, tugas pengantaran dapat dibuat jika memenuhi aturan aplikasi dan permission.

## 6.5 Serah terima dan penyelesaian
1. Cocokkan nomor nota dan identitas penerima.
2. Pastikan seluruh pakaian/layanan pada nota telah diserahkan.
3. Pastikan pembayaran dan sisa tagihan diketahui.
4. Catat serah terima sesuai mekanisme aplikasi.
5. Pesanan baru diselesaikan setelah pelanggan menerima pakaian.

## 6.6 Pembatalan dan koreksi
Pembatalan pesanan hanya diperbolehkan pada status menunggu sesuai aturan bisnis. Jangan menghapus atau mengubah transaksi untuk menyamarkan kesalahan. Laporkan koreksi kepada Owner dan gunakan mekanisme resmi yang tersedia.
