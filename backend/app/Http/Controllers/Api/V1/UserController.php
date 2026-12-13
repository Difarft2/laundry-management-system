<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\User\AddRolesToUserRequest;
use App\Http\Requests\Api\V1\User\RemoveRoleFromUserRequest;
use App\Http\Requests\Api\V1\User\ResetUserPasswordRequest;
use App\Http\Requests\Api\V1\User\StoreUserRequest;
use App\Http\Requests\Api\V1\User\UpdateUserRequest;
use App\Http\Requests\Api\V1\User\UpdateUserStatusRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Services\Administration\AuditTrailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use App\Http\Requests\Api\V1\User\UpdateUserRolesRequest;

class UserController extends Controller
{
    public function __construct(private readonly AuditTrailService $auditTrail)
    {
    }

    /**
     * Menampilkan daftar pengguna.
     */
    public function index(Request $request)
    {
        $users = User::query()
            ->with('roles')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');

                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('no_hp', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('role'), function ($query) use ($request) {
                $query->whereHas('roles', function ($q) use ($request) {
                    $q->where('name', $request->input('role'));
                });
            })
            ->latest()
            ->paginate(15);

        return UserResource::collection($users);
    }

    /**
     * Menambahkan pengguna baru.
     */
    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();

        $roles = $data['roles'];

        unset($data['roles']);

        $this->ensureCreateTargetRoles($request, $roles);

        $user = DB::transaction(function () use ($data, $roles, $request) {
            if ($request->user()->hasRole('owner')) {
                $data['status'] = 'pending';
            }

            $user = User::create($data);

            // New account: assigning the exact full role set at creation is
            // safe (there are no prior roles to preserve).
            $user->syncRoles($roles);

            return $user;
        });

        $this->auditTrail->record(
            $request->user(),
            'user',
            null,
            'create',
            null,
            ['name' => $data['name'], 'email' => $data['email'], 'roles' => $roles]
        );

        return UserResource::make($user->load('roles'))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Menampilkan detail pengguna.
     */
    public function show(User $user)
    {
        $user->load('roles');

        return UserResource::make($user);
    }

    /**
     * Mengubah data pengguna.
     */
    public function update(UpdateUserRequest $request, User $user)
    {
        // Admin cannot modify Admin accounts; Owner cannot manage Admin/Owner.
        $this->ensureTargetRoleAllowed($request, $user);

        $data = $request->validated();

        // Nobody may change their own role or permission via update().
        if ($request->user()->id === $user->id && isset($data['roles'])) {
            abort(403, 'Anda tidak dapat mengubah role atau permission akun sendiri.');
        }

        $roles = $data['roles'] ?? null;

        unset($data['roles']);

        if ($roles !== null) {
            // Role management for multi-role accounts is exclusive to the
            // dedicated endpoints (addRoles/removeRole) so that role changes
            // are additive and never replace the full set implicitly. Using
            // syncRoles() here would silently drop roles the actor may not
            // manage. Redirect to those endpoints instead.
            abort(422, 'Untuk mengelola role gunakan endpoint /users/{user}/roles (tambah) atau /users/{user}/roles/{role} (cabut).');
        }

        DB::transaction(function () use ($user, $data) {
            $user->update($data);
        });

        $this->auditTrail->record(
            $request->user(),
            'user',
            $user->id,
            'update',
            null,
            ['data' => $data]
        );

        return UserResource::make($user->fresh()->load('roles'));
    }

    /**
     * Menambahkan role ke sebuah akun (multi-role). Role yang sudah dimiliki
     * target tidak dihapus; operasi ini akumulatif dan hanya menambah.
     *
     * Admin: boleh menambah Owner/Karyawan/Kurir pada akun yang boleh diatur.
     * Owner: boleh menambah Karyawan/Kurir pada akun yang boleh diatur.
     * Tidak boleh menambahkan role Admin oleh siapa pun.
     */
    public function addRoles(AddRolesToUserRequest $request, User $user)
    {
        $roles = $request->validated('roles');

        // Nobody may add role Admin via this endpoint (Admin is bootstrap-only).
        abort_if(
            in_array('admin', $roles, true),
            403,
            'Role Admin hanya dapat dibuat melalui rbac:bootstrap-admin.'
        );

        $this->ensureTargetRoleAllowed($request, $user);

        // Validasi hierarki aktor: role yang boleh dikelola actor.
        $this->ensureRoleChangesAllowed($request, $roles);

        // Self-role modification: you may not alter your own roles via add/remove.
        abort_if(
            $request->user()->id === $user->id,
            403,
            'Anda tidak dapat mengubah role akun sendiri.'
        );

        DB::transaction(function () use ($user, $roles) {
            foreach ($roles as $roleName) {
                $user->assignRole($roleName);
            }

            // Cegah akun kehilangan seluruh role (penambahan tidak boleh, tapi
            // jaga invariant agar jelas di tengah operasi kolektif).
            abort_if($user->fresh()->getRoleNames()->count() === 0, 422, 'Akun tidak boleh kehilangan seluruh role.');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->auditTrail->record(
            $request->user(),
            'user',
            $user->id,
            'add_roles',
            null,
            ['roles' => $roles]
        );

        return UserResource::make($user->fresh()->load('roles'));
    }

    /**
     * Mencabut satu role dari sebuah akun (multi-role). Role lain tidak dihapus.
     */
    public function removeRole(RemoveRoleFromUserRequest $request, User $user)
    {
        // Role dapat dikirim di URL (DELETE /users/{user}/roles/{role}) atau body.
        $roleName = $request->route('role') ?? $request->validated('role');

        // Role Admin tidak boleh dicabut melalui endpoint ini.
        abort_if(
            $roleName === 'admin',
            403,
            'Role Admin tidak dapat dicabut melalui API.'
        );

        $this->ensureTargetRoleAllowed($request, $user);

        // Self-role modification: you may not alter your own roles via add/remove.
        abort_if(
            $request->user()->id === $user->id,
            403,
            'Anda tidak dapat mengubah role akun sendiri.'
        );

        $user->refresh();

        // Cegah akun kehilangan seluruh role.
        abort_if(
            !$user->hasRole($roleName),
            409,
            'Role yang diminta tidak dimiliki target.'
        );

        $remainingBeforeRemoval = $user->getRoleNames()->diff([$roleName])->count();
        abort_if(
            $remainingBeforeRemoval === 0,
            422,
            'Akun tidak boleh kehilangan seluruh role.'
        );

        // Cegah pencabutan Admin satu-satunya.
        abort_if(
            $roleName === 'owner' && $this->activeOwnerCount() <= 1,
            422,
            'Owner aktif terakhir tidak dapat dicabut.'
        );

        DB::transaction(function () use ($user, $roleName) {
            // Target a single role pivot row; never sync the whole set so other
            // roles are guaranteed to survive even if the actor lacks manage
            // rights over them (they are not part of this operation).
            $role = Role::query()->where('name', $roleName)->first();
            abort_if($role === null, 422, 'Role yang diminta tidak valid.');
            $user->roles()->detach($role->getKey());
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->auditTrail->record(
            $request->user(),
            'user',
            $user->id,
            'remove_role',
            null,
            ['role' => $roleName]
        );

        return UserResource::make($user->fresh()->load('roles'));
    }
    /**
     * Sinkronisasi role secara atomik untuk sebuah akun.
     *
     * Menetapkan daftar role final yang dimiliki akun target.
     * Role yang tidak ada dalam daftar akan dicabut.
     * Role baru akan ditambahkan.
     *
     * Semua perubahan diterapkan dalam satu database transaction.
     */
    public function updateRoles(UpdateUserRolesRequest $request, User $user)
    {
        $roles = $request->validated('roles');
        $actor = $request->user();

        // Role Admin hanya dapat dibuat melalui bootstrap terminal.
        abort_if(
            in_array('admin', $roles, true),
            403,
            'Role Admin hanya dapat dibuat melalui rbac:bootstrap-admin.'
        );

        // Pastikan aktor memiliki kewenangan terhadap target.
        $this->ensureTargetRoleAllowed($request, $user);

        // Pengguna tidak boleh mengubah role akunnya sendiri.
        abort_if(
            $actor->id === $user->id,
            403,
            'Anda tidak dapat mengubah role akun sendiri.'
        );

        // Ambil kondisi role terkini dari database.
        $user->load('roles');

        $currentRoles = $user->getRoleNames()->values()->all();

        // Hitung perubahan role.
        $rolesToAdd = array_values(array_diff($roles, $currentRoles));
        $rolesToRemove = array_values(array_diff($currentRoles, $roles));

        // Validasi kewenangan hanya untuk role yang benar-benar berubah.
        $rolesToChange = array_values(array_unique(array_merge(
            $rolesToAdd,
            $rolesToRemove
        )));

        if ($rolesToChange !== []) {
            $this->ensureRoleChangesAllowed($request, $rolesToChange);
        }

        // Akun harus selalu memiliki minimal satu role.
        $minRoles = 1;

        abort_if(
            count($roles) < $minRoles,
            422,
            'Akun harus memiliki minimal satu role.'
        );

        // Lindungi Owner aktif terakhir.
        if (
            in_array('owner', $rolesToRemove, true)
            && $user->status === 'active'
            && $user->hasRole('owner')
            && $this->activeOwnerCount() <= 1
        ) {
            abort(422, 'Owner aktif terakhir tidak dapat dicabut role-nya.');
        }

        // Terapkan seluruh perubahan secara atomik.
        DB::transaction(function () use ($user, $rolesToAdd, $rolesToRemove, $minRoles) {
            // Tambahkan role baru.
            foreach ($rolesToAdd as $roleName) {
                $user->assignRole($roleName);
            }

            // Cabut hanya role yang tidak lagi dipilih.
            foreach ($rolesToRemove as $roleName) {
                $role = Role::query()
                    ->where('name', $roleName)
                    ->where('guard_name', 'web')
                    ->firstOrFail();

                $user->roles()->detach($role->getKey());
            }

            // Verifikasi kondisi akhir sebelum transaksi diselesaikan.
            $finalRoleCount = $user->fresh()->getRoleNames()->count();

            abort_if(
                $finalRoleCount < $minRoles,
                422,
                'Akun tidak boleh kehilangan seluruh role.'
            );
        });

        // Bersihkan permission cache setelah transaksi berhasil.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Catat perubahan role.
        $this->auditTrail->record(
            $actor,
            'user',
            $user->id,
            'update_roles',
            null,
            [
                'before' => $currentRoles,
                'after' => $roles,
                'added' => $rolesToAdd,
                'removed' => $rolesToRemove,
            ]
        );

        return UserResource::make(
            $user->fresh()->load('roles')
        );
    }


    /**
     * Menghapus pengguna.
     */
    public function destroy(Request $request, User $user)
    {
        abort_if(
            $request->user()->id === $user->id,
            422,
            'Anda tidak dapat menghapus akun sendiri.'
        );

        // Admin dapat menghapus Owner/Karyawan/Kurir; Owner dapat menghapus
        // Karyawan/Kurir. Tidak boleh menghapus Admin lain atau Owner (untuk Owner).
        $this->ensureTargetRoleAllowed($request, $user);

        $this->ensureNotLastOwner($user);

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();

            // V1 keeps its original hard-delete contract; V2 void still soft-deletes.
            $user->forceDelete();
        });

        $this->auditTrail->record(
            $request->user(),
            'user',
            $user->id,
            'delete',
            null,
            null
        );

        return response()->json([
            'message' => 'Pengguna berhasil dihapus.',
        ]);
    }

    /**
     * Reset password pengguna.
     *
     * Admin dan owner lain tidak dapat mereset password akun owner/admin.
     * Cek ini dilaksankan setelah user() dari route model binding.
     */
    public function resetPassword(
        ResetUserPasswordRequest $request,
        User $user
    ) {
        // Admin dapat reset password akun Owner/Karyawan/Kurir (bukan Admin lain).
        // Owner hanya dapat reset password akun Karyawan/Kurir.
        $targetIsOwner = $user->hasRole('owner');
        $targetIsAdmin = $user->hasRole('admin');
        $actorIsAdmin = $request->user()->hasRole('admin');
        $actorIsOwner = $request->user()->hasRole('owner');

        // Owner tidak boleh reset password Admin/Owner.
        if ($actorIsOwner && ($targetIsOwner || $targetIsAdmin)) {
            abort(403, 'Owner tidak dapat mereset password akun Admin atau Owner.');
        }

        // Admin tidak boleh reset password Admin lain (hanya Owner, Admin, Karyawan, Kurir).
        // Admin boleh mereset password Owner, Karyawan, Kurir.
        if ($actorIsAdmin && $targetIsAdmin && $user->id !== $request->user()->id) {
            abort(403, 'Admin tidak dapat mereset password Admin lain.');
        }

        // Karyawan/Kurir tidak boleh reset password orang lain.
        if (!$actorIsAdmin && !$actorIsOwner && $user->id !== $request->user()->id) {
            abort(403, 'Anda tidak dapat mereset password pengguna lain.');
        }

        $user->update([
            'password' => $request->validated('password'),
        ]);

        // Cabut seluruh token milik pengguna.
        $user->tokens()->delete();

        $this->auditTrail->record(
            $request->user(),
            'user',
            $user->id,
            'reset_password',
            null,
            ['password_reset' => true]
        );

        return response()->json([
            'message' => 'Password pengguna berhasil direset.',
        ]);
    }

    /**
     * Mengubah status akun pengguna (aktif, menunggu, ditolak).
     */
    public function updateStatus(
        UpdateUserStatusRequest $request,
        User $user
    ) {
        // Admin cannot change status of Admin accounts; Owner cannot manage Admin/Owner.
        $this->ensureTargetRoleAllowed($request, $user);

        $status = $request->validated('status');

        abort_if(
            $request->user()->id === $user->id,
            422,
            'Anda tidak dapat mengubah status akun sendiri.'
        );

        $this->ensureNotLastActiveOwner($user, $status);
        $this->ensureNotLastActiveAdmin($user, $status);

        if ($user->status === $status) {
            return response()->json([
                'message' => 'Status akun tidak berubah.',
                'data' => UserResource::make($user->load('roles')),
            ]);
        }

        DB::transaction(function () use ($user, $status) {
            $user->update(['status' => $status]);

            // Akun non-aktif langsung kehilangan seluruh sesi yang berjalan.
            if ($status !== 'active') {
                $user->tokens()->delete();
            }
        });

        $messages = [
            'active' => "Akun {$user->name} berhasil diaktifkan.",
            'pending' => "Akun {$user->name} diubah menjadi menunggu persetujuan.",
            'rejected' => "Akun {$user->name} ditolak.",
        ];

        $this->auditTrail->record(
            $request->user(),
            'user',
            $user->id,
            'update_status',
            null,
            ['status' => $status]
        );

        return response()->json([
            'message' => $messages[$status] ?? 'Status akun berhasil diperbarui.',
            'data' => UserResource::make($user->fresh()->load('roles')),
        ]);
    }

    /**
     * Menyetujui pendaftaran pengguna.
     */
    public function approve(User $user)
    {
        abort_if(
            $user->status === 'active',
            422,
            'Pengguna ini sudah aktif.'
        );

        $user->update(['status' => 'active']);

        $this->auditTrail->record(
            request()->user(),
            'user',
            $user->id,
            'approve',
            null,
            ['status' => 'active']
        );

        return response()->json([
            'message' => "Pengguna {$user->name} berhasil disetujui.",
            'data' => UserResource::make($user),
        ]);
    }

    /**
     * Mencegah status owner aktif terakhir diubah menjadi non-aktif.
     */
    private function ensureNotLastActiveOwner(
        User $user,
        string $newStatus
    ): void {
        if ($newStatus === 'active' || !$user->hasRole('owner')) {
            return;
        }

        $activeOwnerCount = User::role('owner')
            ->where('status', 'active')
            ->count();

        abort_if(
            $activeOwnerCount <= 1,
            422,
            'Status owner aktif terakhir tidak dapat diubah.'
        );
    }

    /**
     * Mencegah status admin aktif terakhir diubah menjadi non-aktif.
     */
    private function ensureNotLastActiveAdmin(
        User $user,
        string $newStatus
    ): void {
        if ($newStatus === 'active' || !$user->hasRole('admin')) {
            return;
        }

        $activeAdminCount = User::role('admin')
            ->where('status', 'active')
            ->count();

        abort_if(
            $activeAdminCount <= 1,
            422,
            'Status admin aktif terakhir tidak dapat diubah.'
        );
    }

    /**
     * Validasi role yang boleh ditambah/dicabut oleh aktor.
     *
     * - Role Admin TIDAK PERNAH dapat dikelola melalui API (bootstrap-only).
     * - Admin: boleh mengelola Owner, Karyawan, Kurir.
     * - Owner: hanya boleh mengelola Karyawan, Kurir.
     * - Karyawan/Kurir: ditolak.
     *
     * @param  list<string>  $roleNames
     */
    private function ensureRoleChangesAllowed(Request $request, array $roleNames): void
    {
        $roleNames = array_values(array_unique($roleNames));

        // Role Admin tidak pernah dapat diberikan/dicabut lewat API.
        abort_if(
            in_array('admin', $roleNames, true),
            403,
            'Role Admin hanya dapat dibuat melalui rbac:bootstrap-admin.'
        );

        $actor = $request->user();

        if ($actor->hasRole('admin')) {
            abort_if(
                array_diff($roleNames, ['owner', 'karyawan', 'kurir']) !== [],
                403,
                'Admin hanya dapat mengelola role Owner, Karyawan, dan Kurir.'
            );

            return;
        }

        if ($actor->hasRole('owner')) {
            abort_if(
                array_diff($roleNames, ['karyawan', 'kurir']) !== [],
                403,
                'Owner hanya dapat mengelola role Karyawan dan Kurir.'
            );

            return;
        }

        abort(403, 'Anda tidak memiliki izin untuk mengelola role pengguna.');
    }

    /**
     * Pastikan target role dalam batas kewenangan actor.
     * - Admin: boleh mengelola Owner, Karyawan, Kurir. TIDAK boleh mengelola
     *   akun Admin lain (self-dikelola via edit own profile / reset password sendiri).
     * - Owner: hanya boleh mengelola akun yang TIDAK memiliki role Owner/Admin
     *   (yaitu Karyawan/Kurir, termasuk kombinasi Karyawan+Kurir).
     * - Karyawan/Kurir: tidak dapat mengelola akun lain.
     */
    private function ensureTargetRoleAllowed(Request $request, User $target): void
    {
        $actor = $request->user();

        // Admin boleh mengelola Owner/Karyawan/Kurir, tapi bukan Admin lain.
        if ($actor->hasRole('admin')) {
            abort_if(
                $target->hasRole('admin') && $target->id !== $actor->id,
                403,
                'Admin tidak dapat mengelola akun Admin lain.'
            );

            return;
        }

        if ($actor->hasRole('owner')) {
            // Owner tidak boleh mengelola akun Owner/Admin mana pun, termasuk
            // akun multi-role yang memiliki salah satu role tersebut.
            abort_if(
                $target->hasRole('owner') || $target->hasRole('admin'),
                403,
                'Owner tidak dapat mengelola akun Admin atau Owner.'
            );

            abort_unless(
                $target->getRoleNames()->isNotEmpty(),
                403,
                'Owner hanya dapat mengelola akun Karyawan atau Kurir.'
            );

            return;
        }

        abort_if(
            $actor->id !== $target->id,
            403,
            'Anda tidak memiliki izin untuk mengelola akun ini.'
        );
    }

    /**
     * Validasi target role saat membuat pengguna baru:
     * - Role Admin tidak pernah dapat dibuat lewat API (bootstrap-only).
     * - Admin: boleh membuat Owner/Karyawan/Kurir.
     * - Owner: hanya boleh membuat Karyawan/Kurir.
     */
    private function ensureCreateTargetRoles(Request $request, array $roles): void
    {
        // Role Admin tidak pernah dapat dibuat lewat API.
        abort_if(
            in_array('admin', $roles, true),
            403,
            'Role Admin hanya dapat dibuat melalui rbac:bootstrap-admin.'
        );

        $this->ensureRoleChangesAllowed($request, $roles);
    }

    /**
     * Jumlah Owner aktif (mengabaikan baris soft-deleted).
     */
    private function activeOwnerCount(): int
    {
        return User::role('owner')
            ->where('status', 'active')
            ->count();
    }

    /**
     * Mencegah penghapusan atau penurunan role owner terakhir.
     */
    private function ensureNotLastOwner(
        User $user,
        ?array $newRoles = null
    ): void {
        if (!$user->hasRole('owner')) {
            return;
        }

        if ($newRoles !== null && in_array('owner', $newRoles, true)) {
            return;
        }

        // Only active owners may satisfy the "last owner" guard. Rows left
        // soft-deleted during the V2 period must not authorize removing the
        // final active owner.
        $ownerCount = User::role('owner')->whereNull('deleted_at')->count();

        abort_if(
            $ownerCount <= 1,
            422,
            'Owner terakhir tidak dapat dihapus atau diturunkan rolenya.'
        );
    }
}
