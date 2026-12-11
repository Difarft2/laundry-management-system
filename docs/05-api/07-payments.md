# Payments API

Base path: `/api/v1`. Semua endpoint memerlukan Sanctum.

| Method | Endpoint | Permission / guard |
|---|---|---|
| GET | `/payments` | `payments.view` |
| GET | `/payments/{payment}` | `payments.view` |
| POST | `/payments` | `payments.create` |
| GET | `/payments/export` | `payments.view` + Owner guard |
| GET | `/finance/metode-pembayaran` | `finance.view` |
| GET | `/finance/payment-method-recap` | `finance.view` |

## Create payment
`POST /payments`
```json
{
  "id_pesanan": 123,
  "id_metode_pembayaran": 1,
  "jumlah_bayar": 50000,
  "idempotency_key": "550e8400-e29b-41d4-a716-446655440000",
  "jenis_pembayaran": "pelunasan",
  "status_pembayaran": "berhasil",
  "tanggal_pembayaran": "2026-12-10",
  "catatan": null,
  "amount_received": 50000
}
```

Validasi:
- `id_pesanan`: wajib, harus ada.
- `id_metode_pembayaran`: wajib.
- `jumlah_bayar`: wajib numeric, lebih dari nol.
- `idempotency_key`: wajib UUID; gunakan key unik per transaksi logis dan ulangi key yang sama saat retry aman.
- `jenis_pembayaran`: wajib.
- `status_pembayaran`: opsional.
- `tanggal_pembayaran`: nullable date.
- `catatan`: nullable.
- `amount_received`: wajib numeric, minimum nol.

Alokasi pembayaran, kembalian, dan dampak finansial dihitung/divalidasi backend.

## Payment export
`GET /payments/export` memiliki Owner-only controller guard selain permission route. Filter yang diketahui mencakup `status_pembayaran`, `search`, `jenis_pembayaran`, `id_metode_pembayaran`, `tanggal_mulai`, `tanggal_selesai`. Menghasilkan file Excel.

## Payment method recap
`GET /finance/metode-pembayaran` dan `GET /finance/payment-method-recap` adalah endpoint terpisah. Rekap menerima selector termasuk `period`, `date`, `start_date`, `end_date`; response menggunakan `success`, `data`, dan `notes`.

## Integrity
Pembayaran berhasil dan tidak void menjadi basis pembayaran valid. Refund endpoints tidak aktif pada permukaan route V1 ini.
