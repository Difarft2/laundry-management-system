# Service Management API

Base path: `/api/v1`. Semua endpoint memerlukan Sanctum.

## Services

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/services` | `services.view` |
| GET | `/services/{service}` | `services.view` |
| POST | `/services` | `services.create` |
| PUT | `/services/{service}` | `services.update` |
| DELETE | `/services/{service}` | `services.delete` |

List query:
- `search`
- `jenis_layanan`
- `is_active`
- `per_page` (default 15, minimum 1)

Create/update menggunakan atribut layanan yang divalidasi request, termasuk nama, jenis layanan, harga, deskripsi, dan status aktif.

## Service times

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/service-times` | `service-times.view` |
| GET | `/service-times/{service_time}` | `service-times.view` |
| POST | `/service-times` | `service-times.create` |
| PUT | `/service-times/{service_time}` | `service-times.update` |
| DELETE | `/service-times/{service_time}` | `service-times.delete` |

List query: `search`, `is_active`, `per_page` (default 15, minimum 1).

## Business constraints
- Hanya layanan aktif yang dapat dipilih saat membuat detail pesanan.
- Layanan satuan memerlukan jumlah bilangan bulat.
- Aturan layanan Express 4 Jam dan harga/jenis layanan ditentukan data master dan aturan domain backend; jangan menanamkan harga di client.
- Penghapusan layanan yang direferensikan transaksi dapat dibatasi backend/database.
