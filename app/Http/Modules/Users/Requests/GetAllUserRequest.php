<?php

namespace App\Http\Modules\Users\Requests;

use App\Http\Bases\BasePaginateRequest;

class GetAllUserRequest extends BasePaginateRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'role_id' => ['nullable', 'integer'],
        ];
    }

    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'role_id' => 'rol',
        ];
    }
}
