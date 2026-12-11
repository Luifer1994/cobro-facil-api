<?php

namespace App\Http\Modules\Audit\Requests;

use App\Http\Bases\BasePaginateRequest;
use App\Http\Modules\Audit\Models\AuditLog;
use Illuminate\Validation\Rule;

/** Filtros de la bitácora: qué (categoría), quién, en qué ruta, cuándo, cómo llegó y sobre qué. */
class GetAllAuditLogRequest extends BasePaginateRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'category' => ['nullable', Rule::in(array_keys(AuditLog::CATEGORIES))],
            'user_id' => ['nullable', 'uuid'],
            'route_id' => ['nullable', 'uuid'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'via' => ['nullable', Rule::in(['app', 'sync', 'system'])],
            'subject_type' => ['nullable', 'string', 'max:40'],
            'subject_id' => ['nullable', 'uuid'],
        ];
    }

    public function attributes(): array
    {
        return [...parent::attributes(), 'category' => 'categoría', 'user_id' => 'persona', 'route_id' => 'ruta', 'from' => 'desde', 'to' => 'hasta', 'via' => 'origen'];
    }
}
