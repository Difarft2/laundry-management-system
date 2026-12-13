<?php

namespace App\Http\Requests\Api\V1\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Request untuk mencabut satu role dari sebuah akun.
 *
 * Role dapat dikirim melalui body (`role`) atau melalui segmen URL
 * (DELETE /users/{user}/roles/{role}); keduanya diterima.
 *
 * Role lain yang dimiliki target tidak terpengaruh.
 */
class RemoveRoleFromUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $routeRole = $this->route('role');

        // Bila role datang dari URL, jangan wajibkan di body.
        if ($routeRole !== null) {
            return [
                'role' => [
                    'sometimes',
                    'string',
                    Rule::in(['owner', 'karyawan', 'kurir']),
                ],
            ];
        }

        return [
            'role' => [
                'required',
                'string',
                Rule::in(['owner', 'karyawan', 'kurir']),
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ],
        ];
    }
}
