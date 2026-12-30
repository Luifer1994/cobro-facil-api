<?php

namespace App\Http\Modules\CashSessions\Requests;

use App\Http\Bases\BaseFormRequest;
use App\Support\Country;

class TopUpCashSessionRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'amount' => ['required_without:accounts', 'integer', 'min:'.Country::current()->money()['min_loan'], 'max:999999999'],
            'payment_method_id' => ['nullable', 'uuid'],
            // Repartida: [{ payment_method_id, amount }] en efectivo y sus cuentas.
            'accounts' => ['sometimes', 'array', 'max:10'],
            'accounts.*.payment_method_id' => ['nullable', 'uuid', 'distinct'],
            'accounts.*.amount' => ['required', 'integer', 'min:0', 'max:999999999'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['amount' => 'valor', 'payment_method_id' => 'cuenta', 'note' => 'nota'];
    }
}
