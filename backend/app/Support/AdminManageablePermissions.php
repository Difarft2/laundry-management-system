<?php

namespace App\Support;

/**
 * Strict allowlist of permissions an Admin may manage for Karyawan/Kurir.
 *
 * Only safe, operational permissions are listed. Anything touching
 * Administrasi (users/roles/settings), Keuangan Owner, sensitive approval,
 * or the retired BI domain is intentionally excluded. This list is the single
 * source of truth; both the V1 form request and RolePermissionController use it.
 */
final class AdminManageablePermissions
{
    /** @var list<string> */
    public const ALL = [
        'dashboard.view',

        'services.view',
        'services.create',
        'services.update',
        'services.delete',

        'service-times.view',
        'service-times.create',
        'service-times.update',
        'service-times.delete',

        'payment-methods.view',
        'payment-methods.create',
        'payment-methods.update',
        'payment-methods.delete',

        'orders.view',
        'orders.create',
        'orders.update',
        'orders.update-status',

        'payments.view',
        'payments.create',

        'laundry.view',
        'laundry.update',

        'delivery.view',
        'delivery.assign',
        'delivery.update',
        'delivery.verify',

        'reports.view',
    ];

    /** Roles an Admin is allowed to manage permissions for. */
    public const MANAGEABLE_ROLES = ['karyawan', 'kurir'];

    /**
     * Sensitive permissions that must never be granted through these endpoints,
     * regardless of any future allowlist change. Defence in depth.
     *
     * @var list<string>
     */
    public const SENSITIVE_DENYLIST = [
        'roles.manage',
        'settings.manage',
        'users.view',
        'users.create',
        'users.update',
        'users.delete',
        'users.approve',
        'finance.view',
        'finance.manage',
        'orders.delete',
        'laundry.manage',
        // Retired BI domain — never manageable via API V1.
        'bi.finance.target.view',
        'bi.finance.target.manage',
    ];

    public static function allows(string $permission): bool
    {
        return in_array($permission, self::ALL, true);
    }
}
