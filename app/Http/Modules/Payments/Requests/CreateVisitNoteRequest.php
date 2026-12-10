<?php

namespace App\Http\Modules\Payments\Requests;

use App\Http\Bases\BaseFormRequest;

/** Una nota rápida nueva del "no pagó". El id lo puede poner el celular (creada sin señal). */
class CreateVisitNoteRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'id' => ['nullable', 'uuid'],
            'text' => ['required', 'string', 'min:2', 'max:80'],
        ];
    }

    public function attributes(): array
    {
        return ['text' => 'nota'];
    }
}
