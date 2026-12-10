<?php

use App\Http\Modules\Holidays\Controllers\HolidayController;
use Illuminate\Support\Facades\Route;

Route::prefix('holidays')->middleware('auth:api')->controller(HolidayController::class)->group(function () {
    Route::get('{year}', 'getByYear')->whereNumber('year')->where('year', '20[0-9]{2}')->middleware('permission:settings-show|loans-create|loans-renew');
});
