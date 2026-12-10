<?php

namespace App\Http\Modules\PaymentMethods\Requests;

use App\Http\Bases\BaseFormRequest;

class GetAllPaymentMethodRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['active' => 'estado'];
    }
}
