<?php

namespace App\Http\Modules\Sync\Models;

use App\Http\Bases\BaseModel;

/** Un punto del rastro GPS del cobrador. El id lo pone el celular: si llega dos veces se ignora. */
class Position extends BaseModel
{
    public const UPDATED_AT = null;

    protected $table = 'positions';

    protected $fillable = ['id', 'user_id', 'collection_route_id', 'latitude', 'longitude', 'accuracy', 'speed', 'heading', 'battery', 'recorded_at'];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'accuracy' => 'float',
        'speed' => 'float',
        'heading' => 'float',
        'battery' => 'float',
        'recorded_at' => 'datetime',
    ];
}
