<?php

namespace App\Http\Modules\Loans\Requests;

use App\Http\Bases\BaseFormRequest;
use App\Http\Modules\Settings\Models\BusinessSetting;
use Illuminate\Validation\Rule;

/** Condiciones de un crédito. Nuevo crédito (CreateLoanRequest) le suma el cliente. */
class RenewLoanRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1000', 'max:9999999999'],
            'interest_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'installments_count' => ['required', 'integer', 'min:1', 'max:366'],
            'frequency' => ['required', Rule::in(BusinessSetting::FREQUENCIES)],
            'every_days' => ['nullable', 'required_if:frequency,cada', 'integer', 'min:1', 'max:60'],
            'off_days' => ['present', 'array', 'max:6'],
            'off_days.*' => ['integer', 'between:0,6', 'distinct'],
            'skip_holidays' => ['required', 'boolean'],
            'rounding' => ['required', Rule::in(BusinessSetting::ROUNDINGS)],
            'payment_method_id' => ['required', 'uuid'],
        ];
    }

    public function attributes(): array
    {
        return [
            'amount' => 'monto',
            'interest_rate' => 'interés',
            'installments_count' => 'número de cuotas',
            'frequency' => 'frecuencia',
            'every_days' => 'cada cuántos días',
            'off_days' => 'días sin cobro',
            'skip_holidays' => 'saltar festivos',
            'rounding' => 'redondeo',
            'payment_method_id' => 'medio de entrega',
        ];
    }

    public function messages(): array
    {
        return [
            'amount.min' => 'Presta por lo menos $ 1.000.',
            'off_days.max' => 'Deja por lo menos un día de cobro.',
            'every_days.required_if' => 'Escribe cada cuántos días paga.',
            'payment_method_id.required' => 'Elige cómo entregas el dinero.',
        ];
    }
}
