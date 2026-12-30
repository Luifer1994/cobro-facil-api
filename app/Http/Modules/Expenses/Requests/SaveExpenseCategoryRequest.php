<?php

namespace App\Http\Modules\Expenses\Requests;

use App\Http\Bases\BaseFormRequest;
use App\Http\Modules\Expenses\Models\ExpenseCategory;
use Illuminate\Validation\Rule;

/** Crear o editar una categoría de gasto (la ruta de editar trae `id`). */
class SaveExpenseCategoryRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'icon' => ['required', Rule::in(ExpenseCategory::ICONS)],
            'daily_cap' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'requires_photo' => ['required', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nombre', 'icon' => 'ícono', 'daily_cap' => 'tope diario', 'requires_photo' => 'pedir foto', 'is_active' => 'activa'];
    }
}
