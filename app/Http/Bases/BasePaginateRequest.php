<?php

namespace App\Http\Bases;

class BasePaginateRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'search' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'limit' => 'límite',
            'search' => 'búsqueda',
            'active' => 'estado',
        ];
    }
}
