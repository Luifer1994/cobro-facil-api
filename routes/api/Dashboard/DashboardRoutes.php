<?php

use App\Http\Modules\Dashboard\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Panel del negocio: cada bloque sale según los permisos del usuario (ver GetDashboardService).
Route::prefix('dashboard')->middleware(['auth:api'])->controller(DashboardController::class)->group(function () {
    Route::get('business', 'business')->middleware('permission:dashboard-business');
});
