# Role & Permission API

Base path: `/api/v1`. Semua endpoint memerlukan Sanctum dan permission `roles.manage`.

| Method | Endpoint |
|---|---|
| GET | `/role-permission/{role?}` |
| PUT | `/role-permission/{role?}` |
| GET | `/user-permission/{user}` |
| PUT | `/user-permission/{user}` |
| PUT | `/user-permission/batch/{user}` |

## Role permissions
- GET mengambil daftar permission untuk role yang dipilih atau daftar yang didukung controller.
- PUT memperbarui permission role.

## User permission overrides
- GET mengambil override permission untuk user.
- PUT memperbarui override user.
- PUT batch memperbarui beberapa override dalam satu operasi sesuai validasi request.

## Update payload
Request update role permission memerlukan array `permissions`. Setiap item divalidasi; status override yang diterima:
- `GRANT`
- `REVOKE`
- `DENY`

Gunakan nama permission terdaftar. Jangan membuat permission arbitrer dari client.

## Security
Permission management adalah operasi administratif sensitif. Backend tetap otoritas akhir. Uji perubahan terhadap Owner, Admin, Karyawan, Kurir, dan user-level overrides.
