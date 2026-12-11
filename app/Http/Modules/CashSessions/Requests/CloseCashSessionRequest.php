<?php

namespace App\Http\Modules\CashSessions\Requests;

use App\Http\Bases\BaseFormRequest;

/** Liquidar: el efectivo que entregó el cobrador (contado) y una nota si no cuadra. */
class CloseCashSessionRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return ['counted_cash' => ['required', 'integer', 'min:0', 'max:999999999'], 'note' => ['nullable', 'string', 'max:255']];
    }

    public function attributes(): array
    {
        return ['counted_cash' => 'efectivo que entregó', 'note' => 'nota'];
    }
}
