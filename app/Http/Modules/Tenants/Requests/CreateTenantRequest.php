<?php

namespace App\Http\Modules\Tenants\Requests;

use App\Http\Bases\BaseFormRequest;

class CreateTenantRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:60', 'alpha_dash'],
            'admin_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'password' => ['required', 'string', 'min:8'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre del negocio',
            'slug' => 'identificador',
            'admin_name' => 'nombre del administrador',
            'email' => 'correo',
            'password' => 'contraseña',
        ];
    }
}
