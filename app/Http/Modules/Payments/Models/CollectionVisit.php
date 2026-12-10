<?php

namespace App\Http\Modules\Payments\Models;

use App\Http\Bases\BaseModel;
use App\Traits\Syncable;
use App\Http\Modules\Users\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Visita sin pago ("no pagó") con su motivo. */
class CollectionVisit extends BaseModel
{
    use Syncable;

    public const REASONS = [
        'no_money' => 'No tenía plata',
        'not_home' => 'No estaba en la casa',
        'tomorrow' => 'Dice que pasa mañana',
        'refused' => 'Se niega a pagar',
        'other' => 'Otro motivo',
    ];

    protected $table = 'collection_visits';

    protected $fillable = [
        'id',
        'loan_id',
        'client_id',
        'collection_route_id',
        'reason',
        'note',
        'latitude',
        'longitude',
        'distance_meters',
        'visited_by',
        'recorded_at',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'distance_meters' => 'integer',
        'recorded_at' => 'datetime',
    ];

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'visited_by');
    }
}
