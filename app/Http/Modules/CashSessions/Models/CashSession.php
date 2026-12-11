<?php

namespace App\Http\Modules\CashSessions\Models;

use App\Http\Bases\BaseModel;
use App\Http\Modules\CollectionRoutes\Models\CollectionRoute;
use App\Http\Modules\Users\Models\User;
use App\Traits\Syncable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** La caja de un cobrador en una ruta: abierta con su base; al liquidar se cuenta el efectivo y se cierra. */
class CashSession extends BaseModel
{
    use Syncable;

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
}
