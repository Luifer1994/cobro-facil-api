<?php

namespace App\Http\Modules\CashSessions\Models;

use App\Http\Bases\BaseModel;
use App\Http\Modules\PaymentMethods\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una cuenta de la caja (efectivo o una cuenta personal): la base con la que salió y, al liquidar, lo esperado, lo que
 * tenía, lo que entregó (`delivered_to_id`: a qué cuenta del negocio lo pasó; vacío = en mano) y lo que le quedó.
 */
class CashSessionAccount extends BaseModel
{
    protected $table = 'cash_session_accounts';

    protected $fillable = ['id', 'cash_session_id', 'payment_method_id', 'base_amount', 'expected', 'counted', 'delivered', 'delivered_to_id', 'kept'];

    protected $casts = ['base_amount' => 'integer', 'expected' => 'integer', 'counted' => 'integer', 'delivered' => 'integer', 'kept' => 'integer'];

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function deliveredTo(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'delivered_to_id');
    }
}
