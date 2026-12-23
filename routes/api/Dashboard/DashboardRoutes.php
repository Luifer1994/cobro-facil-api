<?php

use App\Http\Modules\Dashboard\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Panel del negocio: cada bloque sale según los permisos del usuario (ver GetDashboardService).
Route::prefix('dashboard')->middleware(['auth:api'])->controller(DashboardController::class)->group(function () {
    Route::get('business', 'business')->middleware('permission:dashboard-business|routes-live');
    // Mapa "En vivo": las casas de los clientes de hoy y cómo van.
    Route::get('day-stops', 'dayStops')->middleware('permission:routes-live');
});
