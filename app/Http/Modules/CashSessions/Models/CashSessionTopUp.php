<?php

namespace App\Http\Modules\CashSessions\Models;

use App\Http\Bases\BaseModel;
use App\Http\Modules\Users\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una recarga de base durante la caja (p. ej. para entregar un crédito grande). */
class CashSessionTopUp extends BaseModel
{
    protected $table = 'cash_session_top_ups';

    protected $fillable = ['id', 'cash_session_id', 'amount', 'note', 'created_by'];

    protected $casts = ['amount' => 'integer'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
