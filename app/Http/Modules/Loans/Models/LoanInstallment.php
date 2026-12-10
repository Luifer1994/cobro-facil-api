<?php

namespace App\Http\Modules\Loans\Models;

use App\Http\Bases\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanInstallment extends BaseModel
{
    protected $table = 'loan_installments';

    protected $fillable = ['loan_id', 'number', 'due_date', 'amount', 'paid'];

    protected $casts = [
        'number' => 'integer',
        'due_date' => 'date',
        'amount' => 'integer',
        'paid' => 'integer',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }
}
