<?php

namespace App\Http\Modules\PaymentMethods\Requests;

use App\Http\Bases\BaseFormRequest;
use Illuminate\Validation\Rule;

/** Una cuenta personal que registra el mismo usuario (su Nequi, su Bancolombia…). */
class SaveOwnPaymentMethodRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('payment_methods', 'name')->where('owner_id', auth()->id())->ignore($this->route('id'))],
            'account_number' => ['nullable', 'string', 'max:40'],
            'account_holder' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
            // El QR de su Nequi para que el cliente le pague ahí, y el logo (opcionales).
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'qr' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_qr' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Ya tienes una cuenta con ese nombre'];
    }

    public function attributes(): array
    {
        return ['name' => 'nombre', 'account_number' => 'número de cuenta', 'account_holder' => 'a nombre de', 'logo' => 'logo', 'qr' => 'imagen del QR'];
    }
}
