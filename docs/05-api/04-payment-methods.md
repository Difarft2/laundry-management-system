# Payment Methods API

Base path: `/api/v1`. Semua endpoint memerlukan Sanctum.

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/payment-methods` | `payment-methods.view` |
| GET | `/payment-methods/{paymentMethod}` | `payment-methods.view` |
| POST | `/payment-methods` | `payment-methods.create` |
| PUT | `/payment-methods/{paymentMethod}` | `payment-methods.update` |
| PATCH | `/payment-methods/{paymentMethod}/status` | `payment-methods.update` |
| DELETE | `/payment-methods/{paymentMethod}` | `payment-methods.delete` |

## List
`GET /payment-methods`

Query: `search`, `is_active`, `with_summary`, `per_page` (default 10).

## Create
`POST /payment-methods`
```json
{
  "nama_metode": "Transfer Bank",
  "kode": "TRANSFER",
  "deskripsi": "Pembayaran melalui transfer",
  "is_active": true
}
```
- `nama_metode`: wajib, string, maksimum 100 karakter.
- `kode`: wajib, string, maksimum 50 karakter, unik.
- `deskripsi` dan `is_active`: opsional.

## Update
`PUT /payment-methods/{paymentMethod}` menggunakan field parsial sesuai `UpdatePaymentMethodRequest`. `PATCH /status` khusus status aktif/nonaktif.

Jangan menonaktifkan metode yang masih diperlukan untuk pencatatan historis.
