# RBAC Phase 3 — Full Multi-Role Management

This document describes the RBAC Phase 3 implementation: one user account may
hold several roles at once, managed additively under a strict authorization
hierarchy. It complements `RBAC_PHASE2_IMPLEMENTATION.md`.

## 1. Role hierarchy

| Tier | Role | Authority |
|---|---|---|
| 1 | `admin` | System authority. Exactly one account. Only created via `php artisan rbac:bootstrap-admin`. Never assignable through UI/API. |
| 2 | `owner` | Business authority. |
| 3 | `karyawan` | Laundry operations. |
| 3 | `kurir` | Delivery operations. |

`karyawan` and `kurir` are peers; only their duties differ. Roles are
**additive** — a new role never replaces the existing ones.

Supported combinations include `owner + karyawan`, `owner + kurir`,
`karyawan + kurir`, and `owner + karyawan + kurir`.

## 2. Actor → target matrix

| Actor | Target | Operation |
|---|---|---|
| Admin | Owner | Add/revoke Karyawan and Kurir |
| Admin | Karyawan | Add/revoke Karyawan and Kurir |
| Admin | Kurir | Add/revoke Karyawan and Kurir |
| Owner | Karyawan | Add/revoke Karyawan and Kurir |
| Owner | Kurir | Add/revoke Karyawan and Kurir |
| Karyawan | All | Denied |
| Kurir | All | Denied |

Additional rules enforced on every operation:

- **No Admin via UI/API.** The `admin` role is rejected on create, add, and
  remove. It exists solely through `rbac:bootstrap-admin`.
- **No managing Admin accounts.** Admin cannot manage another Admin account.
- **No managing Owner accounts (Owner actor).** Owner cannot add, revoke,
  modify, disable, reset, or delete any account that holds `owner` or `admin` —
  including multi-role accounts that carry one of those roles.
- **No self role modification.** No actor may change their own roles, even if
  they could otherwise manage the account.
- **No total role loss.** An account may never end up with zero roles.
- **Last active Owner is protected.** The final active `owner` cannot be
  revoked or downgraded.
- **Sole Admin protected.** The single Admin account cannot be disabled or
  deleted.

## 3. API

Base path: `/api/v1`. All endpoints require Sanctum and the route permission
`users.update`.

| Method | Endpoint | Body | Effect |
|---|---|---|---|
| POST | `/users/{user}/roles` | `{ "roles": ["kurir"] }` | Adds role(s); existing roles preserved. |
| DELETE | `/users/{user}/roles/{role}` | — | Removes exactly that one role; other roles preserved. |

`POST /users/{user}/roles` accepts one or more role names. The operation is
idempotent: adding a role the target already has is a no-op and does not affect
other roles. Each add/remove runs inside a DB transaction and refreshes the
Spatie permission cache.

`PUT /users/{user}` no longer accepts `roles` (validated as `prohibited`,
422). Role changes must go through the dedicated endpoints so that role
changes are always additive and can never silently drop roles the actor may
not manage.

### Error responses

| Status | Meaning |
|---|---|
| 403 | Actor not permitted (wrong target, self-modification, Admin role requested, Karyawan/Kurir actor). |
| 409 | The role to remove is not held by the target. |
| 422 | Would leave the account with no roles, or would revoke the last active Owner, or `roles` sent to `PUT /users/{user}`. |

## 4. Permission resolution

A multi-role account receives the **union** of the permissions of every role it
holds. The existing `user_permission_overrides` mechanism is preserved:

- `GRANT` — forces the permission on regardless of roles.
- `DENY` — forces the permission off regardless of roles. A `DENY` override
  cannot be bypassed by adding another role that would otherwise grant it.
- `INHERIT` / no row — falls back to the union of role permissions.

Precedence in `App\Models\User::hasPermissionTo()` is: `DENY` → `false`,
`GRANT` → `true`, otherwise the Spatie role-derived check. The Phase 2 final
permission matrix and all `bi.*` grants are unchanged.

## 5. Security considerations

- The frontend is **not** an authorization guard. It hides the Admin option and
  disables role controls it knows the actor cannot use, but every rule is
  enforced server-side.
- The `admin` role is never offered in the UI role selector.
- Role changes are transactional; the last-Owner, total-role-loss, and
  self-modification guards abort the whole operation before any write.
- `rbac:bootstrap-admin` remains the single path to create the system Admin.

## 6. UI

`dashboard/src/components/main/users/UserFormDialog.vue`:

- Shows all current roles as badges and renders only `owner`, `karyawan`,
  `kurir` as selectable (never `admin`).
- On **create**, the selected roles are the account's initial role set.
- On **edit**, toggling a role records an additive change; on save the dialog
  calls `POST /users/{id}/roles` for newly selected roles and
  `DELETE /users/{id}/roles/{role}` for deselected ones, so unmanaged roles
  survive.
- Disables role controls when the actor may not manage the target and surfaces
  the backend rejection message when an operation is refused.

## 7. Tests

`backend/tests/Feature/MultiRoleManagementTest.php` covers Admin, Owner,
Karyawan/Kurir actors, multi-role persistence, aggregated permissions, `DENY`
override precedence, total-role-loss protection, and the `PUT` roles
prohibition. `backend/tests/Feature/UserManagementEscalationTest.php` was
updated to exercise the dedicated role endpoints.
