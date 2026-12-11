<?php

namespace App\Http\Modules\CashSessions\Requests;

use App\Http\Bases\BaseFormRequest;

/** Liquidar: el efectivo que entregó el cobrador (contado) y una nota si no cuadra. */
class CloseCashSessionRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'counted_cash' => ['required_without:accounts', 'integer', 'min:0', 'max:999999999'],
            'accounts' => ['sometimes', 'array', 'max:10'],
            'accounts.*.payment_method_id' => ['required', 'uuid', 'distinct'],
            'accounts.*.counted' => ['required', 'integer', 'min:0', 'max:999999999'],
            'accounts.*.delivered' => ['required', 'integer', 'min:0', 'max:999999999'],
            'accounts.*.delivered_to_id' => ['nullable', 'uuid', 'exists:payment_methods,id'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'counted_cash' => 'efectivo que entregó', 'note' => 'nota', 'accounts' => 'cuentas',
            'accounts.*.counted' => 'lo que tiene', 'accounts.*.delivered' => 'lo que entrega', 'accounts.*.delivered_to_id' => 'cuenta donde entrega',
        ];
    }
}
