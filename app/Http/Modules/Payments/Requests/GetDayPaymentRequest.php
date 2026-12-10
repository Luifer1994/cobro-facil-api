<?php

namespace App\Http\Modules\Payments\Requests;

use App\Http\Bases\BaseFormRequest;

class GetDayPaymentRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ];
    }

    public function attributes(): array
    {
        return ['latitude' => 'ubicación'];
    }
}
