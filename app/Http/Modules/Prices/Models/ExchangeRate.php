<?php

namespace App\Http\Modules\Prices\Models;

use App\Http\Bases\BaseModel;

/** Cuánto vale una unidad de `base` en `currency`. Vive en la base central: es igual para todos los negocios. */
class ExchangeRate extends BaseModel
{
    protected $table = 'exchange_rates';

    protected $connection = 'central';

    protected $fillable = ['base', 'currency', 'rate', 'date'];

    protected $casts = [
        'rate' => 'float',
        'date' => 'date:Y-m-d',
    ];
}
