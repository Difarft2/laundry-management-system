<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'name',
    'email',
    'no_hp',
    'password',
    'status',
])]
#[Hidden([
    'password',
    'remember_token',
])]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes {
        hasPermissionTo as protected spatieHasPermissionTo;
    }

    /** @var array<string, string>|null */
    private ?array $permissionOverrideCache = null;

    public function hasPermissionTo($permission, ?string $guardName = null): bool
    {
        $permissionName = $permission instanceof \Spatie\Permission\Contracts\Permission
            ? $permission->name
            : (string) $permission;

        $override = $this->permissionOverrides()[$permissionName] ?? null;

        return match ($override) {
            'DENY' => false,
            'GRANT' => true,
            default => $this->spatieHasPermissionTo($permission, $guardName),
        };
    }

    /**
     * Override permissions are loaded once per model instance/request instead
     * of querying once for each middleware or policy permission check.
     *
     * @return array<string, string>
     */
    public function permissionOverrides(): array
    {
        if ($this->permissionOverrideCache !== null) {
            return $this->permissionOverrideCache;
        }

        if (! $this->exists) {
            return $this->permissionOverrideCache = [];
        }

        return $this->permissionOverrideCache = \Illuminate\Support\Facades\DB::table('user_permission_overrides')
            ->where('user_id', $this->getKey())
            ->pluck('status', 'permission_name')
            ->all();
    }

    public function clearPermissionOverrideCache(): void
    {
        $this->permissionOverrideCache = null;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
