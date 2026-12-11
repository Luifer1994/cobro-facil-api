<?php

namespace App\Http\Modules\Loans\Requests;

use App\Http\Bases\BasePaginateRequest;
use App\Http\Modules\Settings\Models\BusinessSetting;
use Illuminate\Validation\Rule;

class GetAllLoanRequest extends BasePaginateRequest
{
    public const FILTERS = ['active', 'pending', 'late', 'mora', 'paid', 'renewed', 'rejected', 'all'];

    /** `date_by`: qué fecha mira el rango: el día que se prestó (start) o el de la última cuota (end). */
    public const DATE_FIELDS = ['start', 'end'];

    public const ORIGINS = ['new', 'renewal'];

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'filter' => ['nullable', Rule::in(self::FILTERS)],
            'date_by' => ['nullable', Rule::in(self::DATE_FIELDS)],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'frequency' => ['nullable', Rule::in(BusinessSetting::FREQUENCIES)],
            'origin' => ['nullable', Rule::in(self::ORIGINS)],
        ];
    }

    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'filter' => 'filtro',
            'date_by' => 'tipo de fecha',
            'date_from' => 'fecha desde',
            'date_to' => 'fecha hasta',
            'frequency' => 'frecuencia',
            'origin' => 'origen',
        ];
    }
}
