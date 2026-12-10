<?php

namespace App\Http\Modules\Expenses\Requests;

use App\Http\Bases\BaseFormRequest;

/** Un gasto de la ruta. La foto va por multipart. `id` y `recorded_at` los manda el celular cuando lo hizo sin señal. */
class CreateExpenseRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'id' => ['nullable', 'uuid'],
            'expense_category_id' => ['required', 'uuid'],
            'amount' => ['required', 'integer', 'min:100', 'max:99999999'],
            'note' => ['nullable', 'string', 'max:255'],
            'evidence' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'recorded_at' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return ['expense_category_id' => 'categoría', 'amount' => 'valor', 'note' => 'nota', 'evidence' => 'foto del recibo'];
    }

    public function messages(): array
    {
        return ['expense_category_id.required' => 'Elige en qué gastaste.', 'amount.min' => 'Escribe cuánto gastaste.'];
    }
}
