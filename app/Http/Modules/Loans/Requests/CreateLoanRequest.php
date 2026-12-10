<?php

namespace App\Http\Modules\Loans\Requests;

class CreateLoanRequest extends RenewLoanRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'client_id' => ['required', 'uuid']];
    }

    public function attributes(): array
    {
        return [...parent::attributes(), 'client_id' => 'cliente'];
    }

    public function messages(): array
    {
        return [...parent::messages(), 'client_id.required' => 'Busca y elige el cliente.'];
    }
}
