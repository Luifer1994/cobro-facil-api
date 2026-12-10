<?php

use App\Http\Modules\Auth\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::controller(AuthController::class)->group(function () {
        Route::post('validate-email', 'validateEmail')->middleware('throttle:login-lookup');
        Route::post('login', 'login')->middleware('throttle:login');
        Route::post('refresh', 'refresh')->middleware(['tenancy.header', 'auth:api']);
        Route::post('logout', 'logout')->middleware(['tenancy.header', 'auth:api']);
    });
});
