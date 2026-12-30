<?php

namespace App\Http\Modules\Holidays\Models;

use App\Http\Bases\BaseModel;

/** Festivo oficial. Vive en la base central aunque se consulte desde un negocio. */
class Holiday extends BaseModel
{
    protected $table = 'holidays';

    protected $connection = 'central';

    protected $fillable = ['country', 'year', 'date', 'name'];

    protected $casts = [
        'year' => 'integer',
        'date' => 'date:Y-m-d',
    ];
}
