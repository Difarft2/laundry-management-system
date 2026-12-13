<?php

namespace App\Http\Requests\Api\V1\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Request untuk menambahkan satu atau beberapa role ke sebuah akun.
 * Role yang sudah dimiliki target tidak dihapus (akumulatif).
 *
 * Catatan: role `admin` sengaja TIDAK dibatasi di sini agar controller dapat
 * menolaknya dengan 403 (bukan 422), konsisten dengan aturan bootstrap-only.
 */
class AddRolesToUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ],
        ];
    }
}
