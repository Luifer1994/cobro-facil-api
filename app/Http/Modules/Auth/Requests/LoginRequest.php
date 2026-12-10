<?php

namespace App\Http\Modules\Auth\Requests;

use App\Http\Bases\BaseFormRequest;

class LoginRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:160'],
            'password' => ['required', 'string'],
            'tenant_id' => ['nullable', 'uuid'],
        ];
    }

    public function attributes(): array
    {
        return [
            'login' => 'celular o correo',
            'password' => 'contraseña',
        ];
    }
}
