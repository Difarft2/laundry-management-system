# Response, Pagination & Errors

Tidak semua endpoint API V1 memakai envelope response yang sama.

## Success responses
Beberapa controller mengembalikan:
```json
{
  "success": true,
  "message": "Operasi berhasil.",
  "data": {}
}
```
Endpoint lain mengembalikan Laravel Resource/paginator secara langsung. Sebagian endpoint rekap memakai `success`, `data`, dan `notes`. Endpoint export mengembalikan file.

Client harus membaca kontrak per endpoint, bukan mengasumsikan seluruh V1 memiliki `success` dan `data`.

## Pagination
Laravel paginator umumnya memiliki:
- `data`: item halaman saat ini
- `links`: tautan navigasi
- `meta`: current page, per-page, total, informasi halaman

Batas `per_page` mengikuti controller masing-masing.

## HTTP status
| Status | Makna umum |
|---|---|
| 200 | Request berhasil |
| 201 | Resource dibuat |
| 401 | Belum terautentikasi |
| 403 | Tidak memiliki akses |
| 404 | Resource/route tidak ditemukan |
| 422 | Validasi gagal |
| 429 | Rate limit terlampaui |
| 500 | Kesalahan server |

## V1 errors
Laravel dikonfigurasi merender exception API sebagai JSON. Custom error envelope dengan `X-Request-Id`, `success: false`, `message`, dan `errors` hanya diterapkan untuk `/api/v2/*` pada konfigurasi yang diperiksa. Jangan mengasumsikan bentuk itu untuk V1.

Validation error V1 dapat menggunakan format Laravel standar:
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "field": ["The field is required."]
  }
}
```
Pesan aktual dapat mengikuti pesan khusus Form Request.

## Rate limiting and API key
- Login: 5 request/menit.
- Landing delivery request: 10 request/menit.
- Landing tracking: 30 request/menit.
- Landing routes juga memakai middleware `landing.key`.

## Export responses
Finance, payment, dan daily recap export menghasilkan file. Client harus menangani response sebagai download dan mempertahankan nama file/content type dari header.

## Compatibility note
`NormalizeV2Timestamps` dipasang global tetapi no-op di luar `/api/v2`; keberadaan middleware bukan bukti endpoint V2 aktif.
