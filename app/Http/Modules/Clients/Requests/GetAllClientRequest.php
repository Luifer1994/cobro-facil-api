<?php

namespace App\Http\Modules\Clients\Requests;

use App\Http\Bases\BasePaginateRequest;

class GetAllClientRequest extends BasePaginateRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'blocked' => ['nullable', 'boolean'],
            // Puntaje de cómo paga: A · B · C · D o new (aún sin puntaje).
            'score' => ['nullable', 'in:A,B,C,D,new'],
        ];
    }

    public function attributes(): array
    {
        return [...parent::attributes(), 'blocked' => 'bloqueo', 'score' => 'puntaje'];
    }
}
