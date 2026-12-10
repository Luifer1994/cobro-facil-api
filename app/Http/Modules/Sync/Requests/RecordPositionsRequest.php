<?php

namespace App\Http\Modules\Sync\Requests;

use App\Http\Bases\BaseFormRequest;

class RecordPositionsRequest extends BaseFormRequest
{
    public const MAX_POSITIONS = 500;

    public function rules(): array
    {
        return [
            'positions' => ['required', 'array', 'min:1', 'max:'.self::MAX_POSITIONS],
            'positions.*.id' => ['required', 'uuid'],
            'positions.*.latitude' => ['required', 'numeric', 'between:-90,90'],
            'positions.*.longitude' => ['required', 'numeric', 'between:-180,180'],
            'positions.*.accuracy' => ['nullable', 'numeric', 'min:0'],
            'positions.*.speed' => ['nullable', 'numeric'],
            'positions.*.heading' => ['nullable', 'numeric'],
            'positions.*.battery' => ['nullable', 'numeric', 'between:0,1'],
            'positions.*.recorded_at' => ['nullable', 'date'],
        ];
    }
}
