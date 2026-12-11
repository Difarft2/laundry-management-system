# User Management API

Base path: `/api/v1`. Semua endpoint memerlukan Sanctum.

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/users` | `users.view` |
| GET | `/users/{user}` | `users.view` |
| POST | `/users` | `users.create` |
| PUT | `/users/{user}` | `users.update` |
| PATCH | `/users/{user}/status` | `users.update` |
| PUT | `/users/{user}/reset-password` | `users.update` |
| PATCH | `/users/{user}/approve` | `users.approve` |
| DELETE | `/users/{user}` | `users.delete` |

## List
`GET /users?search=andi&role=karyawan`
- `search`: pencarian sesuai controller.
- `role`: filter role.
- Pagination: 15 item per halaman.

## Create
`POST /users`
```json
{
  "name": "Nama Karyawan",
  "email": "karyawan@example.test",
  "password": "strong-password",
  "no_hp": "081234567890",
  "roles": ["karyawan"]
}
```
`name`, `email`, `password` wajib. `roles` wajib berupa array minimal satu role valid. `no_hp` opsional.

## Update and account actions
- `PUT /users/{user}`: field parsial sesuai `UpdateUserRequest`.
- `PATCH /users/{user}/status`: mengubah status akun sesuai nilai yang divalidasi backend.
- `PUT /users/{user}/reset-password`: reset password user.
- `PATCH /users/{user}/approve`: menyetujui akun yang menunggu persetujuan.
- `DELETE /users/{user}`: perilaku mengikuti controller; jangan mengasumsikan hard delete.

Access dapat dipengaruhi guard tambahan di controller dan konfigurasi role/permission.
