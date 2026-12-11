<?php

namespace App\Http\Modules\Dashboard\Requests;

use App\Http\Bases\BaseFormRequest;

class GetDashboardRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'route_id' => ['nullable', 'uuid'],
            // Periodo (días del negocio). Sin él, el día de hoy.
            'from' => ['nullable', 'date_format:Y-m-d', 'required_with:to'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from', 'required_with:from'],
            // Todo: desde el primer movimiento hasta hoy.
            'all' => ['nullable', 'boolean'],
        ];
    }
}
