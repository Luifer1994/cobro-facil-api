<?php

namespace App\Http\Modules\CollectionRoutes\Requests;

use App\Http\Bases\BaseFormRequest;
use App\Http\Modules\CollectionRoutes\Models\CollectionRoute;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CreateCollectionRouteRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80', Rule::unique(CollectionRoute::class, 'name')->ignore($this->route('id'))],
            'color' => ['required', Rule::in(CollectionRoute::COLORS)],
            'max_loan_amount' => ['nullable', 'integer', 'min:1'],
            'max_portfolio' => ['nullable', 'integer', 'min:1'],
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
            'max_loan_amount' => 'tope por crédito',
            'max_portfolio' => 'tope de dinero en la calle',
            'user_ids' => 'cobradores',
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Ya hay una ruta con ese nombre.'];
    }

    /** Un crédito no puede ser más grande que todo lo que la ruta puede tener en la calle. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $perLoan = $this->input('max_loan_amount');
            $portfolio = $this->input('max_portfolio');
            if ($perLoan && $portfolio && (int) $perLoan > (int) $portfolio) {
                $validator->errors()->add('max_loan_amount', 'No puede ser mayor que el tope de dinero en la calle.');
            }
        }];
    }
}
