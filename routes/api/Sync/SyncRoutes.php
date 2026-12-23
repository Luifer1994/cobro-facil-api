<?php

use App\Http\Modules\Sync\Controllers\SyncController;
use App\Http\Modules\Sync\Support\SyncScope;
use Illuminate\Support\Facades\Route;

// Trabajo sin conexión del cobrador, en la ruta activa (X-Route-ID). Sincroniza quien tenga alguna pantalla que
// funciona sin señal: el pull baja solo lo que puede ver (SyncScope) y cada comando del push revisa su propio permiso.
$fieldWork = 'permission:'.implode('|', SyncScope::PERMISSIONS);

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
