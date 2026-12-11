# Delivery / Antar-Jemput API

Base path: `/api/v1`. Semua endpoint memerlukan Sanctum.

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/delivery-tasks` | `delivery.view` |
| POST | `/delivery-tasks` | `delivery.assign` |
| GET | `/delivery-tasks/couriers` | `delivery.assign` |
| GET | `/delivery-tasks/{deliveryTask}` | `delivery.view` |
| PATCH | `/delivery-tasks/{deliveryTask}/verify` | `delivery.verify` |
| PATCH | `/delivery-tasks/{deliveryTask}/reject` | `delivery.verify` |
| PATCH | `/delivery-tasks/{deliveryTask}/assign` | `delivery.assign` |
| PATCH | `/delivery-tasks/{deliveryTask}/accept` | `delivery.update` |
| PATCH | `/delivery-tasks/{deliveryTask}/status` | `delivery.update` |

## List filters
`GET /delivery-tasks`

Query: `search`, `status`, `jenis`, `id_kurir`, `unassigned`, `assigned`, `tanggal_mulai`, `tanggal_selesai`, `include_active`, `per_page` (default 15, maksimum 100).

## Create task
`POST /delivery-tasks`
```json
{
  "id_pesanan": 123,
  "jenis_antar_jemput": "penjemputan",
  "id_kurir": null,
  "alamat_tujuan": "Alamat tujuan",
  "nama_penerima": "Penerima",
  "no_hp_penerima": "081234567890",
  "jadwal": "2026-12-11 09:00:00",
  "catatan": "Hubungi sebelum datang"
}
```

Validasi:
- `id_pesanan`: wajib, pesanan harus ada.
- `jenis_antar_jemput`: wajib, `penjemputan` atau `pengantaran`.
- `id_kurir`: nullable; jika diisi harus user dengan role kurir.
- `alamat_tujuan`: wajib.
- `nama_penerima`, `no_hp_penerima`, `jadwal`, `catatan`: opsional.
- Pesanan tidak boleh sudah memiliki tugas dengan jenis yang sama.

## Status and assignment
Verifikasi/reject memakai `delivery.verify`; penugasan kurir memakai `delivery.assign`; penerimaan tugas dan pembaruan status memakai `delivery.update`. Status dan transisi divalidasi backend.

## Role visibility
Data tugas kurir dibatasi sesuai assignment dan role. Filter client bukan kontrol keamanan; backend menentukan scope data.
