<?php

namespace App\Http\Modules\PaymentMethods\Requests;

use App\Http\Bases\BaseFormRequest;
use Illuminate\Validation\Rule;

/** Los interruptores del listado mandan un solo campo: todo es opcional y lo que no llega se conserva. */
class UpdatePaymentMethodRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:60', Rule::unique('payment_methods', 'name')->ignore($this->route('id'))->where(fn ($query) => $this->input('owner_id') ? $query->where('owner_id', $this->input('owner_id')) : $query->whereNull('owner_id'))],
            // Cuenta personal de un usuario (p. ej. el Nequi de Jhon): su saldo es parte de su caja.
            'owner_id' => ['nullable', 'uuid', 'exists:users,id'],
            // Medio del negocio: si `restrict_users`, solo se les muestra al cobrar a `user_ids`; si no, a todos.
            'restrict_users' => ['nullable', 'boolean'],
            'user_ids' => ['sometimes', 'array'],
            'user_ids.*' => ['uuid', 'exists:users,id'],

            'account_number' => ['nullable', 'string', 'max:40'],
            'account_holder' => ['nullable', 'string', 'max:120'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'qr' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_qr' => ['nullable', 'boolean'],
            'require_proof' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Ya tienes un medio de pago con ese nombre'];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'account_number' => 'número de cuenta',
            'account_holder' => 'a nombre de',
            'logo' => 'logo',
            'qr' => 'imagen del QR',
        ];
    }
}
