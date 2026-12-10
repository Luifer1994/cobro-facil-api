<?php

use App\Http\Modules\Push\Controllers\DeviceTokenController;
use Illuminate\Support\Facades\Route;

/*
| Este celular recibe (o deja de recibir) las notificaciones de la sesión. Va bajo auth/ como auth/me: es de la sesión,
| no de un módulo con permiso. La app lo manda con X-Tenant-ID.
*/
Route::prefix('auth/devices')->middleware(['tenancy.header', 'auth:api'])->controller(DeviceTokenController::class)->group(function () {
    Route::post('/', 'store');
    Route::post('remove', 'destroy');
});
