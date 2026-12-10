<?php

namespace App\Http\Modules\CollectionRoutes\Requests;

use App\Http\Bases\BaseFormRequest;
use App\Http\Modules\CollectionRoutes\Models\CollectionRoute;
use Illuminate\Validation\Rule;

class CreateCollectionRouteRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80', Rule::unique(CollectionRoute::class, 'name')->ignore($this->route('id'))],
            'color' => ['required', Rule::in(CollectionRoute::COLORS)],
            'daily_goal' => ['required', 'integer', 'min:0'],
            'loan_limit' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['uuid', 'distinct', 'exists:users,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'color' => 'color',
            'daily_goal' => 'meta diaria',
            'loan_limit' => 'tope por crédito',
            'user_ids' => 'cobradores',
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Ya hay una ruta con ese nombre.'];
    }
}
