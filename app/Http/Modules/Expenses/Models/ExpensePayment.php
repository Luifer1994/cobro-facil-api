<?php

namespace App\Http\Modules\Expenses\Models;

use App\Http\Bases\BaseModel;
use App\Http\Modules\PaymentMethods\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una parte de lo que se pagó en un gasto: cuánto salió por cada medio (solo el efectivo sale de la caja). */
class ExpensePayment extends BaseModel
{
    protected $table = 'expense_payments';

    protected $fillable = ['expense_id', 'payment_method_id', 'amount'];

    protected $casts = ['amount' => 'integer'];

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }
}
