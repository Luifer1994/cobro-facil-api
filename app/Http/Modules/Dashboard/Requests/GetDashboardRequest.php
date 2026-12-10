<?php

namespace App\Http\Modules\Dashboard\Requests;

use App\Http\Bases\BaseFormRequest;

class GetDashboardRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return ['route_id' => ['nullable', 'uuid']];
    }
}
