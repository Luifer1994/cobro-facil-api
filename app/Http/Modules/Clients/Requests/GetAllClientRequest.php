<?php

namespace App\Http\Modules\Clients\Requests;

use App\Http\Bases\BasePaginateRequest;

class GetAllClientRequest extends BasePaginateRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'blocked' => ['nullable', 'boolean']];
    }

    public function attributes(): array
    {
        return [...parent::attributes(), 'blocked' => 'bloqueo'];
    }
}
