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
            'name' => ['sometimes', 'required', 'string', 'max:60', Rule::unique('payment_methods', 'name')->ignore($this->route('id'))],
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
