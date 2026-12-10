<?php

namespace App\Http\Modules\PaymentMethods\Requests;

use App\Http\Bases\BaseFormRequest;
use App\Http\Modules\PaymentMethods\Models\PaymentMethod;
use Illuminate\Validation\Rule;

class CreatePaymentMethodRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $types = array_diff(array_keys(PaymentMethod::TYPES), [PaymentMethod::CASH]);

        return [
            'type' => ['required', Rule::in($types)],
            'name' => ['required_if:type,'.PaymentMethod::OTHER, 'nullable', 'string', 'max:60'],
            'account_number' => ['nullable', 'string', 'max:40'],
            'account_holder' => ['nullable', 'string', 'max:120'],
            'breb_key' => ['nullable', 'string', 'max:60'],
            'qr' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'require_proof' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'medio de pago',
            'name' => 'nombre del banco',
            'account_number' => 'número o cuenta',
            'account_holder' => 'a nombre de',
            'breb_key' => 'llave Bre-B',
            'qr' => 'imagen del QR',
        ];
    }
}
