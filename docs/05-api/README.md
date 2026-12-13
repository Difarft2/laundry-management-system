# API Documentation — Laundry Management Systemment System

## Cakupan
- Base path: `/api/v1`
- Format request utama: JSON; endpoint export menghasilkan berkas Excel.
- Autentikasi endpoint privat: Laravel Sanctum.
- Dokumentasi disusun dari route, controller, Form Request, Resource, middleware, dan feature test.

## Daftar dokumen
1. [Authentication](01-authentication.md)
2. [User Management](02-user-management.md)
3. [Service Management](03-service-management.md)
4. [Payment Methods](04-payment-methods.md)
5. [Orders](05-orders-api.md)
6. [Delivery / Antar-Jemput](06-antar-jemput-api.md)
7. [Payments](07-payments.md)
8. [Dashboard](08-dashboard-api.md)
9. [Expenses](09-expenses-api.md)
10. [Public Landing](10-landing-delivery-api.md)
11. [Settings](11-settings-api.md)
12. [Finance Reporting](12-finance-reporting.md)
13. [Employee Experience](13-employee-experience.md)
14. [Role & Permissions](14-role-permissions.md)
15. [Response & Errors](15-response-and-errors.md)

## Dokumen RBAC
- [RBAC Phase 2 — Implementation Summary](RBAC_PHASE2_IMPLEMENTATION.md)
- [RBAC Phase 3 — Full Multi-Role Management](RBAC_PHASE3_MULTI_ROLE.md)

## Base URL
```text
http://localhost:8000/api/v1
```
Ganti host sesuai environment. Jangan menaruh token, API key, atau kredensial di dokumentasi publik.

## Autentikasi
Endpoint privat mengharuskan:
```http
Authorization: Bearer <token>
Accept: application/json
```
Endpoint publik tidak membutuhkan Bearer token. Endpoint landing tetap dilindungi middleware API key sesuai konfigurasi server.

## Konvensi
- Path parameter ditulis dengan kurung kurawal, misalnya `{order}`.
- ID menggunakan ID yang dikembalikan API.
- Nilai status dan enum bersifat case-sensitive.
- Contoh payload menunjukkan bentuk request, bukan data produksi.
- Controller/model yang ada tidak otomatis berarti endpoint-nya aktif.

## Sumber kebenaran
Jika dokumentasi berbeda dengan implementasi, verifikasi `backend/routes/api.php`, controller, Form Request, Resource, middleware/permission, dan feature test terkait.
