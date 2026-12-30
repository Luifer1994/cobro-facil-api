<?php

use App\Http\Modules\Holidays\Controllers\HolidayController;
use App\Support\Country;
use Illuminate\Support\Facades\Route;

// Público, para la calculadora y la tarjeta de la página: los mismos festivos de la app. Con tope por IP.
Route::get('public/holidays/{country}/{year}', [HolidayController::class, 'getByCountry'])
    ->whereIn('country', Country::codes())->where('year', '20[0-9]{2}')
    ->middleware(['throttle:60,1', 'cache.headers:public;max_age=86400;etag']);

Route::prefix('holidays')->middleware('auth:api')->controller(HolidayController::class)->group(function () {
    Route::get('{year}', 'getByYear')->whereNumber('year')->where('year', '20[0-9]{2}')->middleware('permission:settings-show|loans-create|loans-renew');
});
