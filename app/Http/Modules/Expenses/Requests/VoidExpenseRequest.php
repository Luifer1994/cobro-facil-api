<?php

namespace App\Http\Modules\Expenses\Requests;

use App\Http\Bases\BaseFormRequest;

class VoidExpenseRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:3', 'max:255']];
    }

    public function attributes(): array
    {
        return ['reason' => 'motivo'];
    }
}
