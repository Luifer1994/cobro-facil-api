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
            // La app ya sabe trabajar con otros países (moneda, indicativo, documento).
            'supports_countries' => ['nullable', 'boolean'],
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
