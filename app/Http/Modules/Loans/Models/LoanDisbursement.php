<?php

namespace App\Http\Modules\Loans\Models;

use App\Http\Bases\BaseModel;
use App\Http\Modules\PaymentMethods\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una parte de la entrega del dinero: cuánto salió por cada medio (efectivo, Nequi, Bancolombia…). */
class LoanDisbursement extends BaseModel
{
    protected $table = 'loan_disbursements';

    protected $fillable = ['loan_id', 'payment_method_id', 'amount'];

    protected $casts = ['amount' => 'integer'];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }
}
