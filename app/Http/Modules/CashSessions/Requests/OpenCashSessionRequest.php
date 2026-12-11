<?php

namespace App\Http\Modules\CashSessions\Requests;

use App\Http\Bases\BaseFormRequest;

class OpenCashSessionRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'uuid'],
            'collection_route_id' => ['required', 'uuid'],
            'base_amount' => ['required', 'integer', 'min:0', 'max:999999999'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['user_id' => 'cobrador', 'collection_route_id' => 'ruta', 'base_amount' => 'base', 'note' => 'nota'];
    }
}
