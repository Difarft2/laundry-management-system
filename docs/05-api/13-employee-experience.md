# Employee Experience API

Base path: `/api/v1`. Endpoint memerlukan Sanctum dan permission.

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/employee/dashboard` | `employee.dashboard.view` |
| GET | `/employee/daily-recap` | `employee.daily-recap.view` |
| GET | `/employee/daily-recap/export` | `finance.view` |

Walaupun domain Employee Experience dipisahkan secara konseptual, route aktif saat ini tetap berada di prefix `/api/v1`.

## Employee dashboard
`GET /employee/dashboard`

Mengembalikan ringkasan employee experience sesuai scope permission dan user terautentikasi.

## Daily recap
`GET /employee/daily-recap`

Mengembalikan rekap aktivitas harian. Parameter tanggal/filter mengikuti validasi controller dan `DailyRecapService`.

## Export daily recap
`GET /employee/daily-recap/export`

Permission route: `finance.view`. Menghasilkan file export; perlakukan sebagai download, bukan JSON list.

Hak akses tiap endpoint berdiri sendiri.
