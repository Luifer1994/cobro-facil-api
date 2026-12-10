<?php

namespace App\Http\Modules\Sync\Requests;

use App\Http\Bases\BaseFormRequest;

class PullSyncRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'cursor' => ['nullable', 'integer', 'min:0'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
