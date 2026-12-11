<?php

namespace App\Http\Modules\Payments\Requests;

use App\Http\Bases\BasePaginateRequest;
use Illuminate\Validation\Rule;

class GetAllPaymentRequest extends BasePaginateRequest
{
    public const STATUSES = ['valid', 'voided', 'all'];

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'date' => ['nullable', 'date_format:Y-m-d'],
            // Un rango (el detalle de una ruta, reportes); si llega, manda sobre `date`.
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            // Todo el historial de la ruta (sin fecha).
            'all' => ['nullable', 'boolean'],
            'payment_method_id' => ['nullable', 'uuid'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ];
    }

    public function attributes(): array
    {
        return [...parent::attributes(), 'date' => 'fecha', 'payment_method_id' => 'medio de pago', 'status' => 'estado'];
    }
}
