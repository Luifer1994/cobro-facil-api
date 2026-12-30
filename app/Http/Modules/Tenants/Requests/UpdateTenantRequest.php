<?php

namespace App\Http\Modules\Tenants\Requests;

use App\Http\Bases\BaseFormRequest;
use App\Http\Modules\Tenants\Models\Tenant;
use App\Support\Country;
use App\Support\DocumentNumber;
use Illuminate\Validation\Rule;

/** El correo no se edita aquí: es el acceso del administrador del negocio. */
class UpdateTenantRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $country = Country::of($this->input('country'), $this->input('currency'));

        return [
            'name' => ['required', 'string', 'max:120'],
            // Sin país (una app sin actualizar) sigue siendo Colombia.
            'country' => ['sometimes', Rule::in(Country::codes())],
            'currency' => ['sometimes', Rule::in($country->currencies())],
            'timezone' => ['sometimes', Rule::in($country->timezones())],
            'document_type' => ['required', Rule::in(DocumentNumber::types($country))],
            'document_number' => [
                'required', 'string', 'max:20',
                Rule::unique(Tenant::class, 'document_number')->ignore($this->route('id')),
                DocumentNumber::rule($country, $this->input('document_type')),
            ],
            'phone' => ['required', $country->phoneRule()],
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
            'country' => 'país',
            'currency' => 'moneda',
            'timezone' => 'zona horaria',
            'is_active' => 'estado',
        ];
    }

    public function messages(): array
    {
        return ['document_number.unique' => 'Ya hay otro negocio registrado con ese documento.'];
    }
}
