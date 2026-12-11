<?php

namespace App\Http\Requests\Api\V1\Permission;

use App\Support\AdminManageablePermissions;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UserPermissionOverrideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'permission_name' => [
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

                    // Strict allowlist for Admin-managed Karyawan/Kurir users.
                    if (! AdminManageablePermissions::allows($value)) {
                        $fail('Permission ini tidak dapat dikelola Admin.');
                    }
                },
            ],
            'status' => ['required', 'string', 'in:GRANT,DENY,INHERIT'],
        ];
    }

    public function messages(): array
    {
        return [
            'permission_name.required' => 'Nama permission wajib diisi.',
            'permission_name.exists' => 'Permission tidak valid.',
            'status.required' => 'Status permission wajib diisi.',
            'status.in' => 'Status permission harus GRANT, DENY, atau INHERIT.',
        ];
    }
}
