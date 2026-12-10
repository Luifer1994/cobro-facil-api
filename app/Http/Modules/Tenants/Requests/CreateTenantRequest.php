<?php

namespace App\Http\Modules\Tenants\Requests;

use App\Http\Bases\BaseFormRequest;
use App\Http\Modules\Tenants\Models\Tenant;
use App\Support\DocumentNumber;
use Illuminate\Validation\Rule;

class CreateTenantRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:60', 'alpha_dash'],
            'document_type' => ['required', Rule::in(DocumentNumber::TYPES)],
            'document_number' => ['required', 'string', 'max:20', Rule::unique(Tenant::class, 'document_number'), DocumentNumber::rule($this->input('document_type'))],
            'phone' => ['required', 'digits:10'],
            'admin_name' => ['required', 'string', 'max:120'],
            // Correo del negocio y acceso de su administrador: es el mismo.
            'email' => ['required', 'email', 'max:160'],
            'password' => ['required', 'string', 'min:8'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre del negocio',
            'slug' => 'identificador',
            'document_type' => 'tipo de documento',
            'document_number' => 'número de documento',
            'phone' => 'celular',
            'admin_name' => 'nombre del administrador',
            'email' => 'correo',
            'password' => 'contraseña',
        ];
    }

    public function messages(): array
    {
        return ['document_number.unique' => 'Ya hay un negocio registrado con ese documento.'];
    }
}
