<?php

namespace App\Http\Modules\Payments\Requests;

use App\Http\Bases\BaseFormRequest;
use App\Http\Modules\Payments\Models\CollectionVisit;
use Illuminate\Validation\Rule;

class CreateVisitPaymentRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'id' => ['nullable', 'uuid'],
            'loan_id' => ['required', 'uuid'],
            'reason' => ['required', Rule::in(array_keys(CollectionVisit::REASONS))],
            'note' => ['nullable', 'string', 'max:255', 'required_if:reason,other'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'recorded_at' => ['nullable', 'date'],
            // La nota rápida que tocó (cuenta su uso para ordenarlas).
            'visit_note_id' => ['nullable', 'uuid'],
        ];
    }

    public function attributes(): array
    {
        return ['loan_id' => 'crédito', 'reason' => 'motivo', 'note' => 'nota', 'latitude' => 'ubicación'];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Elige por qué no pagó.',
            'note.required_if' => 'Cuenta qué pasó.',
        ];
    }
}
