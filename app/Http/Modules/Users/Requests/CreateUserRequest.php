<?php

namespace App\Http\Modules\Users\Requests;

use App\Http\Bases\BaseFormRequest;
use App\Http\Modules\Users\Models\User;
use Illuminate\Validation\Rule;

/**
 * En un negocio el usuario entra con su celular (obligatorio) y el correo es opcional.
 * En el panel de la plataforma el correo es obligatorio y no hay datos de cobro.
 */
class CreateUserRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $id = $this->route('id');
        $inTenant = tenancy()->initialized;

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => [$inTenant ? 'nullable' : 'required', 'email', 'max:160', Rule::unique(User::class, 'email')->ignore($id)],
            'phone' => [$inTenant ? 'required' : 'nullable', 'digits:10', Rule::unique(User::class, 'phone')->ignore($id)],
            'document_number' => ['nullable', 'regex:/^\d{5,10}$/'],
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:8'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_active' => ['nullable', 'boolean'],
        ];

        if (! $inTenant) {
            return $rules;
        }

        return [
            ...$rules,
            'route_ids' => ['nullable', 'array'],
            'route_ids.*' => ['uuid', 'distinct', 'exists:collection_routes,id'],
            'daily_base' => ['nullable', 'integer', 'min:0'],
            'loan_limit' => ['nullable', 'integer', 'min:0'],
            'can_change_interest' => ['nullable', 'boolean'],
            'require_payment_photo' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'email' => 'correo',
            'phone' => 'celular',
            'document_number' => 'cédula',
            'password' => 'contraseña',
            'role_id' => 'rol',
            'route_ids' => 'rutas',
            'daily_base' => 'base diaria',
            'loan_limit' => 'tope para prestar sin aprobación',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.unique' => 'Ya hay un usuario con ese celular.',
            'email.unique' => 'Ya hay un usuario con ese correo.',
            'document_number.regex' => 'La cédula lleva solo números (entre 5 y 10).',
        ];
    }
}
