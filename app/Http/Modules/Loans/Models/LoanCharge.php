<?php

namespace App\Http\Modules\Loans\Models;

use App\Http\Bases\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cargo descontado al entregar (seguro, papelería…). Guarda cómo se calculó: el negocio puede cambiar su configuración después. */
class LoanCharge extends BaseModel
{
    protected $table = 'loan_charges';

    protected $fillable = ['loan_id', 'name', 'type', 'value', 'amount'];

    protected $casts = [
        'value' => 'float',
        'amount' => 'integer',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }
}
