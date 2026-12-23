<?php

use App\Http\Modules\Auth\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::controller(AuthController::class)->group(function () {
        Route::post('validate-login', 'validateLogin')->middleware('throttle:login-lookup');
        Route::post('login', 'login')->middleware('throttle:login');
        // Sin auth:api: se renueva justo cuando el token ya venció (auth:api lo rechazaría). Lo valida RefreshTokenService.
        Route::post('refresh', 'refresh')->middleware(['tenancy.header', 'throttle:60,1']);
        Route::get('me', 'me')->middleware(['tenancy.header', 'auth:api']);
        Route::post('broadcasting', 'broadcasting')->middleware(['tenancy.header', 'auth:api']);
        Route::post('logout', 'logout')->middleware(['tenancy.header', 'auth:api']);
    });
});
