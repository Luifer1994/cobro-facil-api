<?php

use App\Http\Modules\Sync\Controllers\SyncController;
use Illuminate\Support\Facades\Route;

// Trabajo sin conexión del cobrador, en la ruta activa (X-Route-ID). Cualquiera que trabaje en la calle puede sincronizar;
// cada comando del push revisa además su propio permiso (cobrar, prestar, registrar clientes o gastos).
$fieldWork = 'permission:payments-create|loans-create|clients-create|expenses-create|loans-list';

Route::prefix('sync')->middleware(['auth:api', 'route.active'])->controller(SyncController::class)->group(function () use ($fieldWork) {
    Route::get('ping', 'ping')->middleware($fieldWork);
    Route::get('pull', 'pull')->middleware($fieldWork);
    Route::post('push', 'push')->middleware($fieldWork);
    Route::post('positions', 'positions')->middleware($fieldWork);
});

// Mapa "En vivo" del dueño o administrador.
Route::prefix('sync')->middleware(['auth:api'])->controller(SyncController::class)->group(function () {
    Route::get('live', 'live')->middleware('permission:routes-live');
    Route::get('trail/{userId}', 'trail')->middleware('permission:routes-live');
});
