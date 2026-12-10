<?php

namespace App\Http\Modules\Expenses\Requests;

use App\Http\Bases\BasePaginateRequest;
use Illuminate\Validation\Rule;

/** Gastos de la ruta en un rango de días (por defecto hoy). */
class GetAllExpenseRequest extends BasePaginateRequest
{
    public const STATUSES = ['valid', 'voided', 'all'];

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'expense_category_id' => ['nullable', 'uuid'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ];
    }

    public function attributes(): array
    {
        return [...parent::attributes(), 'from' => 'desde', 'to' => 'hasta', 'expense_category_id' => 'categoría', 'status' => 'estado'];
    }
}
