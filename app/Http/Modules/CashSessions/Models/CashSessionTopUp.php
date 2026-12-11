<?php

namespace App\Http\Modules\CashSessions\Models;

use App\Http\Bases\BaseModel;
use App\Http\Modules\PaymentMethods\Models\PaymentMethod;
use App\Http\Modules\Users\Models\User;
use App\Support\Money;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una recarga de base durante la caja (p. ej. para entregar un crédito grande). */
class CashSessionTopUp extends BaseModel
{
    use Auditable;

    protected $table = 'cash_session_top_ups';

    protected $fillable = ['id', 'cash_session_id', 'payment_method_id', 'amount', 'note', 'created_by'];

    protected $casts = ['amount' => 'integer'];

    /** A qué cuenta llegó (vacío = efectivo). */
    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Bitácora: recargar la base de una caja (en efectivo o a una cuenta). */
    public function auditEvent(string $event): ?array
    {
        if ($event !== 'created') {
            return null;
        }
        $session = CashSession::query()->with('collector:id,name')->find($this->cash_session_id);

        return [
            'category' => 'cash',
            'action' => 'cash.top_up',
            'summary' => 'recargó '.Money::format((int) $this->amount).' a la base'.($session?->collector ? " de {$session->collector->name}" : ''),
            'detail' => implode(' · ', array_filter([$this->paymentMethod?->name ?? 'Efectivo', $this->note])),
            'route_id' => $session?->collection_route_id,
        ];
    }
}
