# Public Landing API

Base path: `/api/v1`. Endpoint ini tidak menggunakan Bearer Sanctum token, tetapi dilindungi middleware `landing.key` dan rate limit. API key dikirim sesuai konfigurasi middleware server; jangan masukkan nilainya ke source code publik.

## Create pickup request
`POST /landing/delivery-requests`

Throttle: 10 request/menit.

```json
{
  "nama": "Nama Pelanggan",
  "telepon": "081234567890",
  "alamat": "Alamat lengkap penjemputan"
}
```

Validasi:
- `nama`: required string, max 150.
- `telepon`: required string, max 20, hanya karakter nomor telepon yang diizinkan.
- `alamat`: required string, max 1000.
- Input string di-trim sebelum validasi.

Berhasil: HTTP 201, `success`, `message`, dan `data` berisi ID tugas, status awal, `created_at`. Status awal `menunggu_verifikasi`, sumber `landing`, jenis `penjemputan`.

## Track order
`GET /landing/track/{kode_pesanan}`

Throttle: 30 request/menit. Kode pesanan di-trim dan diubah uppercase sebelum pencarian.

Response sukses `success: true` dan `data` berisi:
- `nomor_nota`
- `nama_pelanggan`
- `status`
- `estimasi_selesai`
- `layanan[]`: nama, jumlah, satuan, subtotal
- `subtotal`
- `riwayat_status[]`: status dan waktu

Jika nomor nota tidak ditemukan: HTTP 404, `success: false`, pesan `Nomor nota tidak ditemukan.`

## Privacy
Tracking hanya mengembalikan subset data yang dipilih controller. Jangan menambahkan informasi kontak/alamat atau data internal ke endpoint publik tanpa tinjauan privasi.
