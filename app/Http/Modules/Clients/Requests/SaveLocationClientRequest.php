<?php

namespace App\Http\Modules\Clients\Requests;

use App\Http\Bases\BaseFormRequest;

class SaveLocationClientRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'location_accuracy' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return ['latitude' => 'ubicación', 'longitude' => 'ubicación', 'location_accuracy' => 'precisión'];
    }

    public function messages(): array
    {
        return ['latitude.required' => 'No tenemos tu ubicación: activa el GPS.', 'longitude.required' => 'No tenemos tu ubicación: activa el GPS.'];
    }
}
