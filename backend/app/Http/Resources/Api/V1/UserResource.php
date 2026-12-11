<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'no_hp' => $this->no_hp,

            'roles' => $this->getRoleNames()->values(),

            // getAllPermissions() does not know about user_permission_overrides.
            // Evaluate the complete known permission set through User::hasPermissionTo
            // so /auth/login, /auth/me, and the management UI agree with middleware.
            'permissions' => \Spatie\Permission\Models\Permission::query()
                ->where('guard_name', 'web')
                ->get()
                ->filter(fn ($permission) => $this->resource->hasPermissionTo($permission))
                ->pluck('name')
                ->values(),

            'status' => $this->status,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
