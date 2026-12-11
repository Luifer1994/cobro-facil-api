<?php

namespace App\Http\Modules\CashSessions\Requests;

use App\Http\Bases\BaseFormRequest;

class OpenCashSessionRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'uuid'],
            'base_amount' => ['required_without:accounts', 'integer', 'min:0', 'max:999999999'],
            // La base repartida en sus cuentas (efectivo, su Nequi…). Sin esto, toda la base va en efectivo.
            'accounts' => ['sometimes', 'array', 'max:10'],
            'accounts.*.payment_method_id' => ['required', 'uuid', 'distinct'],
            'accounts.*.amount' => ['required', 'integer', 'min:0', 'max:999999999'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['user_id' => 'cobrador', 'base_amount' => 'base', 'note' => 'nota'];
    }
}
