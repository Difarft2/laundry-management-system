# Expenses API

Base path: `/api/v1`. Semua endpoint memerlukan Sanctum.

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/expenses` | `finance.view` |
| POST | `/expenses` | `finance.manage` |
| PUT | `/expenses/{pengeluaran}` | `finance.manage` |
| DELETE | `/expenses/{pengeluaran}` | `finance.manage` |

## List
`GET /expenses`

Query: `search`, `kategori`, `tanggal_mulai`, `tanggal_selesai`, `per_page` (default 15, batas 1–100). Hasil menggunakan Laravel pagination.

## Create
`POST /expenses`
```json
{
  "kategori": "Operasional",
  "deskripsi": "Pembelian bahan",
  "jumlah": 75000,
  "tanggal": "2026-12-10"
}
```
- `kategori`: required string, max 100.
- `deskripsi`: nullable string, max 255.
- `jumlah`: required numeric, minimum 0.
- `tanggal`: required date.

Status pembayaran awal dicatat backend sebagai unpaid.

## Update
`PUT /expenses/{pengeluaran}` menggunakan field parsial: `kategori`, `deskripsi`, `jumlah`, `tanggal`, dengan aturan validasi sesuai field masing-masing.

## Cancel
`DELETE /expenses/{pengeluaran}` melakukan pembatalan logis, bukan hard delete. Status menjadi `dibatalkan`; perubahan dan alasan dicatat untuk audit. Pemanggilan ulang pada pengeluaran yang sudah dibatalkan bersifat idempotent.

## Accounting
Pengeluaran dibatalkan dikecualikan dari perhitungan biaya aktif. Pencatatan pengeluaran dan pembayaran pengeluaran adalah konsep berbeda. Jangan mengasumsikan endpoint pembayaran pengeluaran aktif jika tidak tercantum pada route.
