<?php

namespace App\Http\Modules\Auth\Requests;

use App\Http\Bases\BaseFormRequest;

class ValidateLoginRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:160'],
        ];
    }

    public function attributes(): array
    {
        return ['login' => 'celular o correo'];
    }
}
