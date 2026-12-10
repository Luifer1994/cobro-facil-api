<?php

namespace App\Http\Modules\Loans\Requests;

use App\Http\Bases\BasePaginateRequest;
use Illuminate\Validation\Rule;

class GetAllLoanRequest extends BasePaginateRequest
{
    public const FILTERS = ['active', 'pending', 'late', 'mora', 'paid', 'renewed', 'rejected', 'all'];

    public function rules(): array
    {
        return [...parent::rules(), 'filter' => ['nullable', Rule::in(self::FILTERS)]];
    }

    public function attributes(): array
    {
        return [...parent::attributes(), 'filter' => 'filtro'];
    }
}
