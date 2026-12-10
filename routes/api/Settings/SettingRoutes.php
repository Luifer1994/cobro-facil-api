<?php

use App\Http\Modules\Settings\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::prefix('settings')->middleware('auth:api')->controller(SettingController::class)->group(function () {
    Route::get('show', 'show')->middleware('permission:settings-show');
    Route::put('update', 'update')->middleware('permission:settings-update');
});
