<?php

namespace App\Http\Modules\Push\Requests;

use App\Http\Bases\BaseFormRequest;

class RegisterDeviceTokenRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => 'required|string|max:512',
            'platform' => 'nullable|string|in:android,ios,web',
        ];
    }

    public function attributes(): array
    {
        return [
            'token' => 'token del celular',
            'platform' => 'plataforma',
        ];
    }
}
