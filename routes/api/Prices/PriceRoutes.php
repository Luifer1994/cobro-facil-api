<?php

use App\Http\Modules\Prices\Controllers\PriceController;
use Illuminate\Support\Facades\Route;

// Público, para la página: el precio en la moneda de cada país. Con tope por IP; el cambio entra una vez al día.
Route::get('public/prices', [PriceController::class, 'getAll'])
    ->middleware(['throttle:60,1', 'cache.headers:public;max_age=3600;etag']);
