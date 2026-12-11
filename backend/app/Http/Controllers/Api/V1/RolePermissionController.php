<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Permission\BatchUserPermissionOverrideRequest;
use App\Http\Requests\Api\V1\Permission\UpdateRolePermissionRequest;
use App\Http\Requests\Api\V1\Permission\UserPermissionOverrideRequest;
use App\Models\User;
use App\Services\Administration\AuditTrailService;
use App\Support\AdminManageablePermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionController extends Controller
{
    public function __construct(private readonly AuditTrailService $auditTrail)
    {
    }

    public function index(Request $request)
    {
        $this->ensureAccessManager($request);

        $roleName = $request->route('role') ?? $request->query('role');

        abort_unless(in_array($roleName, AdminManageablePermissions::MANAGEABLE_ROLES, true), 404);

        $role = Role::findByName($roleName, 'web');
        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', AdminManageablePermissions::ALL)
            ->get();

        $rolePermissions = [];
        foreach ($permissions as $permission) {
            $rolePermissions[$permission->name] = [
                'name' => $permission->name,
                'granted' => $role->hasPermissionTo($permission),
            ];
        }

        return response()->json([
            'success' => true,
            'role' => $roleName,
            'permissions' => $rolePermissions,
        ]);
    }

    public function update(UpdateRolePermissionRequest $request, string $roleName)
    {
        $this->ensureAccessManager($request);

        // Admin may only manage Karyawan/Kurir roles, never Owner/Admin.
        // Owner may manage all except they cannot downgrade the last Owner (handled by logic if needed, 
        // but here we manage PERMISSIONS of the role, not the role assignment itself).
        $isOwner = $request->user()->hasRole('owner');
        if (! $isOwner) {
            // Admin may only manage Karyawan/Kurir; non-manageable roles are
            // not disclosed to Admin via 404 (consistent with the escalation
            // test contract and the original 404 behavior).
            abort_unless(in_array($roleName, AdminManageablePermissions::MANAGEABLE_ROLES, true), 404);
        }

        $role = Role::findByName($roleName, 'web');

        $validated = $request->validated();
        $permissionsToUpdate = $validated['permissions'] ?? [];

        $before = $role->permissions->pluck('name')->all();

        DB::transaction(function () use ($role, $permissionsToUpdate, $isOwner) {
            foreach ($permissionsToUpdate as $permission) {
                $permName = $permission['name'];
                $status = $permission['status'];

                $this->assertV1PermissionName($permName);

                // Admin is restricted to allowlist. Owner is not restricted for V1 permissions,
                // but still cannot manage bi.* here.
                if (! $isOwner) {
                    $this->assertAdminManageable($permName);
                    $this->assertNotSensitiveEscalation($permName);
                }

                if ($status === 'GRANT') {
                    $role->givePermissionTo($permName);
                } elseif ($status === 'REVOKE' || $status === 'DENY') {
                    $role->revokePermissionTo($permName);
                }
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $after = $role->fresh()->permissions->pluck('name')->all();

        $this->auditTrail->record(
            $request->user(),
            'role',
            $role->id,
            'update_permissions',
            ['role' => $roleName, 'permissions' => $before],
            ['role' => $roleName, 'permissions' => $after]
        );

        return response()->json([
            'success' => true,
            'message' => 'Permission role berhasil diupdate.',
            'role' => $roleName,
        ]);
    }

    /**
     * @param  int  $userId
     */
    public function updateUser(UserPermissionOverrideRequest $request, $userId)
    {
        abort_unless($request->user()->hasAnyRole(['admin', 'owner']), 403);

        $user = User::findOrFail($userId);

        // Admin cannot edit own permissions.
        if ($user->id === $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat mengubah permission akun sendiri.',
            ], 403);
        }

        // Admin cannot edit permissions of Owner/Admin.
        if ($user->hasRole('owner') || $user->hasRole('admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat mengubah permission akun Admin atau Owner.',
            ], 403);
        }

        // Only Karyawan/Kurir can be targeted.
        abort_unless($user->hasAnyRole(AdminManageablePermissions::MANAGEABLE_ROLES), 403, 'Target hanya boleh Karyawan atau Kurir.');

        $validated = $request->validated();
        $permissionName = $validated['permission_name'];
        $status = $validated['status']; // GRANT, DENY, or INHERIT

        $this->assertV1PermissionName($permissionName);
        $this->assertAdminManageable($permissionName);
        $this->assertNotSensitiveEscalation($permissionName);

        DB::transaction(function () use ($user, $permissionName, $status) {
            if ($status === 'INHERIT') {
                // Remove any override, so user inherits from role
                DB::table('user_permission_overrides')
                    ->where('user_id', $user->id)
                    ->where('permission_name', $permissionName)
                    ->delete();
            } elseif ($status === 'GRANT') {
                DB::table('user_permission_overrides')
                    ->upsert(
                        [
                            [
                                'user_id' => $user->id,
                                'permission_name' => $permissionName,
                                'status' => 'GRANT',
                            ]
                        ],
                        ['user_id', 'permission_name'],
                        ['status' => 'GRANT']
                    );
            } elseif ($status === 'DENY') {
                DB::table('user_permission_overrides')
                    ->upsert(
                        [
                            [
                                'user_id' => $user->id,
                                'permission_name' => $permissionName,
                                'status' => 'DENY',
                            ]
                        ],
                        ['user_id', 'permission_name'],
                        ['status' => 'DENY']
                    );
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user->clearPermissionOverrideCache();

        $this->auditTrail->record(
            $request->user(),
            'user',
            $user->id,
            'update_permission_override',
            null,
            ['permission' => $permissionName, 'status' => $status]
        );

        return response()->json([
            'success' => true,
            'message' => 'Permission akun berhasil diupdate.',
            'user' => $user->name,
            'permission' => $permissionName,
            'status' => $status,
        ]);
    }

    /**
     * Batch update override permission untuk pengguna (atomic transaction).
     * Semua permission diterapkan dalam satu transaksi — gagal utuh jika ada yang salah.
     */
    public function updateUserBatch(BatchUserPermissionOverrideRequest $request, $userId)
    {
        abort_unless($request->user()->hasAnyRole(['admin', 'owner']), 403);

        $user = User::findOrFail($userId);

        // Admin tidak dapat mengedit permission diri sendiri, Owner, atau Admin lain.
        if ($user->id === $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat mengubah permission akun sendiri.',
            ], 403);
        }

        // Admin tidak dapat mengubah permission Owner/Admin.
        if ($user->hasRole('owner') || $user->hasRole('admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat mengubah permission akun Admin atau Owner.',
            ], 403);
        }

        // Only Karyawan/Kurir can be targeted.
        abort_unless($user->hasAnyRole(AdminManageablePermissions::MANAGEABLE_ROLES), 403, 'Target hanya boleh Karyawan atau Kurir.');

        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated) {
            foreach ($validated['permissions'] as $item) {
                $permissionName = $item['permission_name'];
                $status = $item['status']; // GRANT, DENY, or INHERIT

                $this->assertV1PermissionName($permissionName);
                $this->assertAdminManageable($permissionName);
                $this->assertNotSensitiveEscalation($permissionName);

                if ($status === 'INHERIT') {
                    // Remove any override, so user inherits from role
                    DB::table('user_permission_overrides')
                        ->where('user_id', $user->id)
                        ->where('permission_name', $permissionName)
                        ->delete();
                } elseif ($status === 'GRANT') {
                    DB::table('user_permission_overrides')
                        ->upsert(
                            [
                                [
                                    'user_id' => $user->id,
                                    'permission_name' => $permissionName,
                                    'status' => 'GRANT',
                                ]
                            ],
                            ['user_id', 'permission_name'],
                            ['status' => 'GRANT']
                        );
                } elseif ($status === 'DENY') {
                    DB::table('user_permission_overrides')
                        ->upsert(
                            [
                                [
                                    'user_id' => $user->id,
                                    'permission_name' => $permissionName,
                                    'status' => 'DENY',
                                ]
                            ],
                            ['user_id', 'permission_name'],
                            ['status' => 'DENY']
                        );
                }
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user->clearPermissionOverrideCache();

        $this->auditTrail->record(
            $request->user(),
            'user',
            $user->id,
            'batch_update_permissions',
            null,
            ['permissions' => $validated['permissions']]
        );

        return response()->json([
            'success' => true,
            'message' => 'Permission akun berhasil diupdate (batch).',
            'user' => $user->name,
        ]);
    }

    /**
     * @param  int  $userId
     */
    public function showUserOverrides(Request $request, $userId)
    {
        abort_unless($request->user()->hasAnyRole(['admin', 'owner']), 403);

        $user = User::findOrFail($userId);

        // Admin cannot view permissions for self, other Admin, or Owner.
        if ($user->id === $request->user()->id || $user->hasRole('admin') || $user->hasRole('owner')) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Admin atau Owner tidak dapat dikelola.',
            ], 403);
        }

        // Only Karyawan/Kurir can be targeted.
        abort_unless($user->hasAnyRole(AdminManageablePermissions::MANAGEABLE_ROLES), 403, 'Target hanya boleh Karyawan atau Kurir.');

        // Get user's role-based permissions
        $overrides = DB::table('user_permission_overrides')
            ->where('user_id', $userId)
            ->pluck('status', 'permission_name');

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', AdminManageablePermissions::ALL)
            ->get()
            ->mapWithKeys(function ($permission) use ($user, $overrides) {
                $status = $overrides->get($permission->name) ?? 'INHERIT';

                return [
                    $permission->name => [
                        'name' => $permission->name,
                        'status' => $status,
                        'granted' => $user->hasPermissionTo($permission->name),
                    ]
                ];
            });

        return response()->json([
            'success' => true,
            'user' => $userId,
            'permissions' => $permissions,
        ]);
    }

    private function ensureAccessManager(Request $request): void
    {
        abort_unless(
            $request->user()?->hasAnyRole(['owner', 'admin']),
            403,
            'Anda tidak memiliki izin mengelola hak akses.'
        );
    }

    /**
     * BI permissions are managed by the V2 contract, never through the V1
     * role/user permission endpoints. The retired `bi.*` domain is excluded.
     */
    private function assertV1PermissionName(string $permissionName): void
    {
        abort_unless(
            ! str_starts_with($permissionName, 'bi.'),
            403,
            'Permission BI tidak dapat dikelola melalui API V1.'
        );
    }

    /**
     * Admin may only manage a strict allowlist for Karyawan/Kurir.
     */
    private function assertAdminManageable(string $permissionName): void
    {
        abort_unless(
            AdminManageablePermissions::allows($permissionName),
            403,
            'Permission ini tidak dapat dikelola Admin.'
        );
    }

    /**
     * Extra guardrail against privilege escalation to sensitive permissions.
     */
    private function assertNotSensitiveEscalation(string $permissionName): void
    {
        abort_unless(
            ! in_array($permissionName, AdminManageablePermissions::SENSITIVE_DENYLIST, true),
            403,
            'Permission sensitif tidak dapat dikelola melalui endpoint ini.'
        );
    }
}
