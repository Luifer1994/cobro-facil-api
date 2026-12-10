<?php

namespace App\Http\Modules\Tenants\Requests;

use App\Http\Bases\BaseFormRequest;
use App\Http\Modules\Tenants\Models\Tenant;
use App\Support\DocumentNumber;
use Illuminate\Validation\Rule;

/** El correo no se edita aquí: es el acceso del administrador del negocio. */
class UpdateTenantRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'document_type' => ['required', Rule::in(DocumentNumber::TYPES)],
            'document_number' => [
                'required', 'string', 'max:20',
                Rule::unique(Tenant::class, 'document_number')->ignore($this->route('id')),
                DocumentNumber::rule($this->input('document_type')),
            ],
            'phone' => ['required', 'digits:10'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre del negocio',
            'document_type' => 'tipo de documento',
            'document_number' => 'número de documento',
            'phone' => 'celular',
            'is_active' => 'estado',
        ];
    }

    public function messages(): array
    {
        return ['document_number.unique' => 'Ya hay otro negocio registrado con ese documento.'];
    }
}
