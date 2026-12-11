<?php

namespace App\Http\Modules\CashSessions\Models;

use App\Http\Bases\BaseModel;
use App\Http\Modules\CollectionRoutes\Models\CollectionRoute;
use App\Http\Modules\Users\Models\User;
use App\Support\Money;
use App\Traits\Auditable;
use App\Traits\Syncable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** La caja de un cobrador en una ruta: abierta con su base; al liquidar se cuenta el efectivo y se cierra. */
class CashSession extends BaseModel
{
    use Auditable, Syncable;

    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    protected $table = 'cash_sessions';

    protected $fillable = [
        'id', 'collection_route_id', 'user_id', 'status', 'base_amount', 'opened_at', 'opened_by', 'open_note',
        'closed_at', 'closed_by', 'totals', 'expected_cash', 'counted_cash', 'difference', 'close_note',
    ];

    protected $casts = [
        'base_amount' => 'integer',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
        'totals' => 'array',
        'expected_cash' => 'integer',
        'counted_cash' => 'integer',
        'difference' => 'integer',
    ];

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(CollectionRoute::class, 'collection_route_id');
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /** Las cuentas de la caja (efectivo y cuentas personales) con su base y, al cerrar, lo que pasó en cada una. */
    public function accounts(): HasMany
    {
        return $this->hasMany(CashSessionAccount::class);
    }

    public function topUps(): HasMany
    {
        return $this->hasMany(CashSessionTopUp::class)->orderBy('created_at');
    }

    /** Bitácora: abrir la caja con su base y liquidarla (lo esperado, lo que entregó y la diferencia). */
    public function auditEvent(string $event): ?array
    {
        $person = $this->collector?->name;
        if ($event === 'created') {
            return ['category' => 'cash', 'action' => 'cash.opened', 'summary' => 'abrió la caja'.($person ? " de {$person}" : ''), 'detail' => 'Base '.Money::format((int) $this->base_amount), 'route_id' => $this->collection_route_id];
        }
        if ($event === 'updated' && $this->wasChanged('status') && $this->status === self::STATUS_CLOSED) {
            return [
                'category' => 'cash',
                'action' => 'cash.settled',
                'summary' => 'liquidó la caja'.($person ? " de {$person}" : ''),
                'detail' => implode(' · ', array_filter(['Esperado '.Money::format((int) $this->expected_cash), 'Entregó '.Money::format((int) $this->counted_cash), (int) $this->difference !== 0 ? 'Diferencia '.Money::format((int) $this->difference) : 'Sin diferencia', $this->close_note])),
                'route_id' => $this->collection_route_id,
            ];
        }

        return null;
    }
}
