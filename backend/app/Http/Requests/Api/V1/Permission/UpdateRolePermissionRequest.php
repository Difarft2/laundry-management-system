<?php

namespace App\Http\Requests\Api\V1\Permission;

use App\Support\AdminManageablePermissions;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRolePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'permissions' => ['required', 'array'],
            'permissions.*.name' => [
                'required',
                'string',
                'exists:permissions,name',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }

                    // BI permissions can never be managed through API V1.
                    if (str_starts_with($value, 'bi.')) {
                        $fail('Permission BI tidak dapat dikelola melalui API V1.');

                        return;
                    }

                    // Strict allowlist for Admin-managed Karyawan/Kurir roles.
                    if (! AdminManageablePermissions::allows($value)) {
                        $fail('Permission tidak dapat dikelola Admin melalui API V1.');
                    }
                },
            ],
            'permissions.*.status' => ['required', 'string', 'in:GRANT,REVOKE,DENY'],
        ];
    }

    public function messages(): array
    {
        return [
            'permissions.required' => 'Daftar permission wajib diisi.',
            'permissions.array' => 'Daftar permission harus berupa array.',
            'permissions.*.name' => 'Nama permission tidak valid.',
            'permissions.*.status' => 'Status permission harus GRANT, REVOKE, atau DENY.',
        ];
    }
}
