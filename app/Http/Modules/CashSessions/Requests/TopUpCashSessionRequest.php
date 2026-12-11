<?php

namespace App\Http\Modules\CashSessions\Requests;

use App\Http\Bases\BaseFormRequest;

class TopUpCashSessionRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1000', 'max:999999999'],
            'payment_method_id' => ['nullable', 'uuid'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['amount' => 'valor', 'payment_method_id' => 'cuenta', 'note' => 'nota'];
    }
}
