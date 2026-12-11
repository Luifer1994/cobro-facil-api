<?php

use App\Http\Modules\CashSessions\Controllers\CashSessionController;
use Illuminate\Support\Facades\Route;

// Liquidación: abrir, recargar y cerrar las cajas de los cobradores. Solo quien liquida (cash-settle).
Route::prefix('cash-sessions')->middleware(['auth:api'])->controller(CashSessionController::class)->group(function () {
    Route::get('board', 'board')->middleware('permission:cash-settle');
    Route::get('get-all', 'getAll')->middleware('permission:cash-settle');
    Route::get('show/{id}', 'show')->middleware('permission:cash-settle');
    Route::post('open', 'open')->middleware('permission:cash-settle');
    Route::post('top-up/{id}', 'topUp')->middleware('permission:cash-settle');
    Route::post('close/{id}', 'close')->middleware('permission:cash-settle');
});
