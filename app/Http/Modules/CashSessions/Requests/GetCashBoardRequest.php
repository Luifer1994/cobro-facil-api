<?php

namespace App\Http\Modules\CashSessions\Requests;

use App\Http\Bases\BasePaginateRequest;

/** Tablero del día (`date`) o historial (`from`, `to`, cobrador, `status`, `differences`: solo las que no cuadraron). */
class GetCashBoardRequest extends BasePaginateRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'date' => ['nullable', 'date_format:Y-m-d'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'user_id' => ['nullable', 'uuid'],
            'status' => ['nullable', 'in:closed,open,all'],
            'differences' => ['nullable', 'boolean'],
        ];
    }
}
