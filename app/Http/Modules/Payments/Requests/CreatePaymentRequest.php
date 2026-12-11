<?php

namespace App\Http\Modules\Payments\Requests;

use App\Http\Bases\BaseFormRequest;

class CreatePaymentRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            // Lo genera el celular: si el mismo pago llega dos veces (sin señal, reintentos) no se guarda doble.
            'id' => ['nullable', 'uuid'],
            'loan_id' => ['required', 'uuid'],
            'amount' => ['required', 'integer', 'min:1'],
            'payment_method_id' => ['required', 'uuid'],
            'evidence' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'location_accuracy' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
            // Hora real del cobro en el celular (DeviceTime decide si se acepta).
            'recorded_at' => ['nullable', 'date'],
            // Mismo cobro pagado con varios medios: las partes comparten este id.
            'group_id' => ['nullable', 'uuid'],
        ];
    }

    public function attributes(): array
    {
        return [
            'loan_id' => 'crédito',
            'amount' => 'valor',
            'payment_method_id' => 'medio de pago',
            'evidence' => 'foto',
            'latitude' => 'ubicación',
            'note' => 'nota',
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Escribe cuánto recibes.',
            'amount.min' => 'Escribe cuánto recibes.',
            'payment_method_id.required' => 'Elige cómo pagó.',
        ];
    }
}
