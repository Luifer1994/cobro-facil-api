<?php

namespace App\Http\Modules\Payments\Models;

use App\Http\Modules\Loans\Models\LoanInstallment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cuánto de un pago fue a cada cuota. */
class PaymentAllocation extends Model
{
    public $timestamps = false;

    protected $table = 'payment_allocations';

    protected $fillable = ['payment_id', 'loan_installment_id', 'amount'];

    protected $casts = ['amount' => 'integer'];

    public function installment(): BelongsTo
    {
        return $this->belongsTo(LoanInstallment::class, 'loan_installment_id');
    }
}
