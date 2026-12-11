# Finance Reporting API

Base path: `/api/v1`. Semua endpoint memerlukan Sanctum.

| Method | Endpoint | Permission / guard |
|---|---|---|
| GET | `/finance/export` | `finance.view` + Owner guard |
| GET | `/finance/metode-pembayaran` | `finance.view` |
| GET | `/finance/payment-method-recap` | `finance.view` |

## Finance export
`GET /finance/export`

Owner-only controller guard. Mengunduh laporan Excel, bukan respons JSON biasa. Filter yang tersedia mencakup status pembayaran, pencarian, jenis pembayaran, metode pembayaran, rentang tanggal, dan periode. Ikuti parameter yang diterima controller export aktif.

## Payment method reporting
Lihat [Payments API](07-payments.md). Rekap metode pembayaran mengembalikan data terstruktur, bukan file export.

## Financial interpretation
- Pendapatan jasa diakui berdasarkan pesanan selesai dan nilai bersih setelah diskon.
- Pembayaran sebelum pesanan selesai tidak otomatis menjadi pendapatan jasa.
- Pembayaran valid memperhitungkan status berhasil, void, amount applied, dan kembalian.
- Transfer antar akun bukan pendapatan atau beban.
- Refund memiliki perlakuan tersendiri; jangan menyimpulkannya dari nilai pembayaran mentah.

## Inactive routes
Jangan gunakan endpoint lama seperti `/finance/laba-rugi` atau `/finance/arus-kas` sebagai V1 aktif jika tidak terdaftar pada route aktif. Pengujian branch ini mengharapkan route lama tersebut 404.
