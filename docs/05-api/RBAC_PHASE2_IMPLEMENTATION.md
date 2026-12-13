# RBAC Phase 2 — Implementation Summary

This document captures the implementation of the RBAC Phase 2 remediation
(Proposal Revision 4) that was executed and verified in this session.

## 1. Scope

The Phase 2 remediation adds/changes the following:

- RBAC synchronization migration (V1 catalog only; BI frozen).
- `rbac:bootstrap-admin` console command (first-admin bootstrap, no takeover).
- RolePermissionController authorization enforcement.
- User-level permission override authorization (Admin roles.manage / Owner users.update).
- Automated tests and documentation.

BI (`bi.*`) grants, individual permissions, and permissions outside the
synchronization catalog are frozen and never modified by the migration.

## 2. Files introduced

### 2.1 `backend/database/migrations/2026_12_13_000001_rbac_phase2_sync_migration.php`
- Self-sufficient, idempotent, transactional sync of the explicit V1 catalog.
- `firstOrCreate` for missing permissions/roles.
- Grants/revokes strictly within the V1 catalog matrix.
- `down()` is a forward-only no-op (does not restore legacy grants).
- Does not touch `bi.*`, `user_permission_overrides`, or `model_has_permissions`.

### 2.2 `backend/database/migrations/2026_12_13_000002_create_rbac_bootstrap_states_table.php`
- Creates the `rbac_bootstrap_states` table with a unique `key` marker used to
  record that the bootstrap has completed (prevents repeated boot and takeover).

### 2.3 `backend/app/Console/Commands/RbacBootstrapAdmin.php`
- Console-only (hidden from help via auto-discovery behavior).
- Non-interactive refusal unless explicitly forced (`--force`).
- Refuses forbidden DB targets (`information_schema`, `mysql`, `performance_schema`, `sys`).
- Requires DB identity confirmation in interactive mode.
- Refuses if any Admin ever existed (including inactive/soft-deleted via `withTrashed`).
- Atomic creation of the Admin + `rbac_bootstrap_states` marker in one transaction.
- No takeover: marker + prior-Admin guard prevent a second bootstrap.

### 2.4 `backend/routes/console.php`
- Registers `rbac:bootstrap-admin` (discovered by the console kernel; registered
  explicitly via `Artisan::command` closure).

### 2.5 `backend/app/Support/AdminManageablePermissions.php`
- `SENSITIVE_DENYLIST` no longer includes `settings.manage` (replaced by
  `system.manage`/`business.manage`). Allowlist and BI denylist preserved.

### 2.6 `backend/app/Http/Controllers/Api/V1/UserController.php`
- New `ensureTargetRoleAllowed`, `ensureCanAssignOwner`, `ensureCanAssignAdmin`,
  `ensureCreateTargetRoles` helpers.
- Admin may manage Owner/Karyawan/Kurir but NOT other Admin accounts.
- Owner may only manage Karyawan/Kurir (no Admin/Owner targets).
- Owner cannot create an Admin/Owner target.
- Admin may assign Admin to any target.

### 2.7 `backend/app/Http/Controllers/Api/V1/FinanceExportController.php`
- `hasRole('owner')` replaced with `hasPermissionTo('finance.view')` so Admin
  and Owner can export; Karyawan/Kurir denied.

### 2.8 `backend/app/Http/Controllers/Api/Employee/DailyRecapController.php`
- Same permission-based change for the daily recap export.

### 2.9 `backend/app/Http/Controllers/Api/V1/PaymentController.php`
- Removed the explicit Owner block for recording payments (Owner is now allowed
  via `payments.create`); authorization is via route middleware.

### 2.10 `backend/routes/api.php`
- Settings group uses `permission:system.manage`.
- Role-level permission management is `roles.manage` (Admin-only).
- User-level permission writes under `users.update` (Admin via roles.manage; Owner via users.update), controller enforces Karyawan/Kurir targets.
- User-level permission read under `users.view`.

### 2.11 `dashboard/src/components/layout/app-layout/sidebar/data.ts`
- `settings.manage` → `system.manage` for the Admin "Pengaturan Sistem" menu.

### 2.12 `dashboard/src/router/index.ts`
- Pengaturan Sistem route permission updated to `system.manage`.

## 3. Test files updated (pre-existing modifications preserved)

The following test files were already modified before this task; they were left
intact and now pass against the final RBAC contract:

- `backend/tests/Feature/RolePermissionTest.php`
- `backend/tests/Feature/RolePermissionEscalationTest.php`
- `backend/tests/Feature/SeederIdempotencyAndRbacAuditTest.php`
- `backend/tests/Feature/UserManagementEscalationTest.php`
- `backend/tests/Feature/V1OwnerRemediationTest.php`
- `backend/tests/Feature/OrderLifecycleStatusTest.php`
- `backend/tests/Feature/FinanceExportAndRbacTest.php`
- `backend/tests/Feature/PaymentMethodNormalizationAndFilterTest.php`
- `backend/tests/Feature/EmployeeExperienceTest.php`

New:

- `backend/tests/Feature/BootstrapAdminTest.php` — bootstrap command behavior.

## 4. Verification

All automated tests were run against `laundry_phase1_test` with
`BI_DB_GUARD_ENABLED=true` and `SELECT DATABASE()` verified before every DB
operation. The Phase 2 migration was executed against `laundry2` earlier in the
session and NOT re-run; this work proceeds with all migration/test operations on
`laundry_phase1_test` only.

See `docs/07-testing/05-test-results.md` for the latest run numbers.

## 5. `rbac:bootstrap-admin` usage and safety gates

Run it as a one-off console command against the target database:

```
php artisan rbac:bootstrap-admin
```

The command is hidden from `php artisan list` discovery output and is intended to be executed once on a freshly provisioned database. It enforces the following gates in order:

1. **Interactive-only** — refuses when stdin is non-interactive, except when `--force` is passed (used by the automated test to mock answers). Production use should not pass `--force`.
2. **Forbidden database targets** — aborts on `information_schema`, `mysql`, `performance_schema`, `sys`, plus any entries in the `RBAC_BOOTSTRAP_FORBIDDEN_DATABASES` environment list.
3. **Database identity confirmation** — requires typing the exact database name before proceeding.
4. **No-prior-Admin guard** — aborts if any user with the `admin` role exists, including inactive or soft-deleted accounts (`withTrashed`). This prevents takeover of an existing Admin.
5. **Bootstrap marker** — aborts if the `rbac_bootstrap_states` table already contains the `admin` marker, providing an independent idempotency lock.
6. **Credential input** — validates the email format, rejects duplicate emails, and enforces a minimum password length of 12 characters.

All writes (Admin user creation, role assignment, and marker insert) happen inside a single DB transaction, so a failure rolls back fully and leaves no partial Admin or marker. After a successful run the marker is set, and any subsequent invocation refuses even if the Admin account were somehow removed.
