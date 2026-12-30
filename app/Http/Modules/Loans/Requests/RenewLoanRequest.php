<?php

namespace App\Http\Modules\Loans\Requests;

use App\Http\Bases\BaseFormRequest;
use App\Http\Modules\Settings\Models\BusinessSetting;
use App\Support\Country;
use App\Support\LoanCharges;
use App\Support\Money;
use Illuminate\Validation\Rule;

/** Condiciones de un crédito. Nuevo crédito (CreateLoanRequest) le suma el cliente. */
class RenewLoanRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            // Lo pone el celular (crédito hecho sin señal): si llega dos veces no se repite.
            'id' => ['nullable', 'uuid'],
            'amount' => ['required', 'integer', 'min:'.Country::current()->money()['min_loan'], 'max:9999999999'],
            'interest_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'installments_count' => ['required', 'integer', 'min:1', 'max:366'],
            'frequency' => ['required', Rule::in(BusinessSetting::FREQUENCIES)],
            'every_days' => ['nullable', 'required_if:frequency,cada', 'integer', 'min:1', 'max:60'],
            'off_days' => ['present', 'array', 'max:6'],
            'off_days.*' => ['integer', 'between:0,6', 'distinct'],
            'skip_holidays' => ['required', 'boolean'],
            'rounding' => ['required', Rule::in(Country::current()->money()['roundings'])],
            'disbursements' => ['present', 'array', 'max:5'],
            'disbursements.*.payment_method_id' => ['required', 'uuid', 'distinct'],
            'disbursements.*.amount' => ['required', 'integer', 'min:1'],
            // Solo cuenta si quien presta tiene loans-charges-edit; si no, se usan los del negocio.
            ...LoanCharges::rules('charges'),
            'charges' => ['sometimes', 'array', 'max:5'],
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
            'disbursements' => 'entrega',
            'disbursements.*.payment_method_id' => 'medio de entrega',
            'disbursements.*.amount' => 'valor entregado',
            'charges' => 'cargos',
        ];
    }

    public function messages(): array
    {
        return [
            'amount.min' => 'Presta por lo menos '.Money::format(Country::current()->money()['min_loan']).'.',
            'off_days.max' => 'Deja por lo menos un día de cobro.',
            'every_days.required_if' => 'Escribe cada cuántos días paga.',
            'disbursements.*.payment_method_id.distinct' => 'No repitas el mismo medio: suma los valores.',
        ];
    }
}
