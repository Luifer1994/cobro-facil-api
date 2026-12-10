<?php

namespace App\Http\Modules\PaymentMethods\Requests;

use App\Http\Bases\BaseFormRequest;

/** El tipo no cambia: para otro banco se agrega otro medio. */
class UpdatePaymentMethodRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:60'],
            'account_number' => ['nullable', 'string', 'max:40'],
            'account_holder' => ['nullable', 'string', 'max:120'],
            'breb_key' => ['nullable', 'string', 'max:60'],
            'qr' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_qr' => ['nullable', 'boolean'],
            'require_proof' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre del banco',
            'account_number' => 'número o cuenta',
            'account_holder' => 'a nombre de',
            'breb_key' => 'llave Bre-B',
            'qr' => 'imagen del QR',
        ];
    }
}
