<?php

namespace App\Http\Modules\PaymentMethods\Requests;

use App\Http\Bases\BasePaginateRequest;

/** `kind`: business (del negocio) · personal (cuentas de personas). */
class GetAllPaymentMethodRequest extends BasePaginateRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'kind' => ['nullable', 'in:business,personal']];
    }
}
