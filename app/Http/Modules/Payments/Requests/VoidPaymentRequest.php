<?php

namespace App\Http\Modules\Payments\Requests;

use App\Http\Bases\BaseFormRequest;

class VoidPaymentRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:3', 'max:255']];
    }

    public function attributes(): array
    {
        return ['reason' => 'motivo'];
    }

    public function messages(): array
    {
        return ['reason.required' => 'Escribe por qué lo anulas.'];
    }
}
