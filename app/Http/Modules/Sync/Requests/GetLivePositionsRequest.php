<?php

namespace App\Http\Modules\Sync\Requests;

use App\Http\Bases\BaseFormRequest;

class GetLivePositionsRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'route_id' => ['nullable', 'uuid'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
