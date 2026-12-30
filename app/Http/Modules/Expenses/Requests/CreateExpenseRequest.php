<?php

namespace App\Http\Modules\Expenses\Requests;

use App\Http\Bases\BaseFormRequest;
use App\Support\Country;

/** Un gasto de la ruta. La foto va por multipart. `id` y `recorded_at` los manda el celular cuando lo hizo sin señal. */
class CreateExpenseRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'id' => ['nullable', 'uuid'],
            'expense_category_id' => ['required', 'uuid'],
            'amount' => ['required', 'integer', 'min:'.Country::current()->money()['min_amount'], 'max:999999999'],
            'note' => ['nullable', 'string', 'max:255'],
            'evidence' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'recorded_at' => ['nullable', 'date'],
            // Con qué se pagó. Sin partes, todo en efectivo.
            'payments' => ['sometimes', 'array', 'max:5'],
            'payments.*.payment_method_id' => ['required', 'uuid', 'distinct'],
            'payments.*.amount' => ['required', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return [
            'expense_category_id' => 'categoría', 'amount' => 'valor', 'note' => 'nota', 'evidence' => 'foto del recibo',
            'payments' => 'medios de pago', 'payments.*.payment_method_id' => 'medio de pago', 'payments.*.amount' => 'valor del medio',
        ];
    }

    public function messages(): array
    {
        return [
            'expense_category_id.required' => 'Elige en qué gastaste.',
            'amount.min' => 'Escribe cuánto gastaste.',
            'payments.*.payment_method_id.distinct' => 'No repitas el mismo medio: suma los valores.',
        ];
    }
}
