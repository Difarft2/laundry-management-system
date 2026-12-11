# Orders API

Base path: `/api/v1`. Semua endpoint memerlukan Sanctum.

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/orders` | `orders.view` |
| GET | `/orders/lookup` | `orders.view` |
| POST | `/orders` | `orders.create` |
| GET | `/orders/{order}` | `orders.view` |
| GET | `/orders/{order}/receipt` | `orders.view` |
| GET | `/orders/{order}/invoice` | `orders.view` |
| POST | `/orders/{order}/invoice/whatsapp` | `orders.view` |
| POST | `/orders/{order}/delivery` | `delivery.assign` |
| PUT | `/orders/{order}` | `orders.update` |
| PATCH | `/orders/{order}/status` | `orders.update-status` |
| DELETE | `/orders/{order}` | `orders.delete` |

## List
`GET /orders`
Query: `search`, `status_pesanan`, `tanggal_mulai`, `tanggal_selesai`, `include_active`, `per_page` (default 15, maksimum 100).

## Create
`POST /orders`
```json
{
  "nama_pelanggan": "Pelanggan",
  "no_hp": "081234567890",
  "alamat": "Alamat pelanggan",
  "tanggal_masuk": "2026-12-10",
  "diskon": 0,
  "catatan": "Catatan",
  "detail_pesanan": [
    {"id_layanan": 1, "jumlah": 3, "catatan": null}
  ],
  "cara_bayar": "later"
}
```

Validasi penting:
- `nama_pelanggan`: wajib, string, maksimum 150.
- `no_hp`: wajib, string, maksimum 20.
- `alamat`, `catatan`: nullable.
- `tanggal_masuk`: wajib tanggal valid.
- `diskon`: nullable numeric, minimum 0.
- `detail_pesanan`: wajib array minimal satu item.
- `detail_pesanan.*.id_layanan`: wajib, layanan harus ada dan aktif.
- `detail_pesanan.*.jumlah`: wajib numeric lebih dari 0.
- `cara_bayar`: opsional, `now` atau `later`.
- Jika `cara_bayar=now`, `id_metode_pembayaran` wajib dan `jumlah_bayar` lebih dari 0.
- `status_pembayaran`: opsional, `pending` atau `berhasil`.

Aturan domain:
- Jumlah layanan satuan harus bilangan bulat.
- Layanan Cuci Basah atau Kering Saja memiliki minimum 5 kg.
- Harga dan total dihitung backend.

## Update
`PUT /orders/{order}` bersifat parsial. Jika `detail_pesanan` dikirim, array harus memiliki minimal satu detail dan lolos validasi backend.

## Lookup, receipt, invoice
- `GET /orders/lookup`: pencarian pesanan; parameter divalidasi controller.
- `GET /orders/{order}/receipt`: receipt.
- `GET /orders/{order}/invoice`: invoice.
- `POST /orders/{order}/invoice/whatsapp`: pemrosesan pengiriman/share invoice mengikuti konfigurasi server.

## Delivery assignment
`POST /orders/{order}/delivery` memerlukan `delivery.assign`, bukan `orders.update-status`.

## Status and delete
`PATCH /orders/{order}/status` memerlukan `orders.update-status`; transisi status ditentukan backend. `DELETE /orders/{order}` mengikuti aturan bisnis dan bukan jaminan hard delete.
