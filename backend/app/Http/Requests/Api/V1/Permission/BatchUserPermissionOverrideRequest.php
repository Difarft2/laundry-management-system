<?php

namespace App\Http\Requests\Api\V1\Permission;

use App\Support\AdminManageablePermissions;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class BatchUserPermissionOverrideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*.permission_name' => [
                'required',
                'string',
                'distinct',
                'exists:permissions,name',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }

                    if (str_starts_with($value, 'bi.') || ! AdminManageablePermissions::allows($value)) {
                        $fail('Permission ini tidak dapat dikelola Admin.');
                    }
                },
            ],
            'permissions.*.status' => ['required', 'string', 'in:GRANT,DENY,INHERIT'],
        ];
    }
}
