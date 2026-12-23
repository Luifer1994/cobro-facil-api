<?php

use App\Http\Modules\Loans\Controllers\LoanController;
use Illuminate\Support\Facades\Route;

// Los créditos son de la ruta activa (X-Route-ID). Los del cliente se ven en todas sus rutas.
Route::prefix('loans')->middleware(['auth:api', 'route.active'])->controller(LoanController::class)->group(function () {
    Route::get('get-all', 'getAll')->middleware('permission:loans-list');
    Route::get('summary', 'summary')->middleware('permission:loans-list');
    Route::get('context', 'context')->middleware('permission:loans-create|loans-renew');
    Route::get('by-client/{clientId}', 'byClient')->middleware('permission:loans-list|clients-show');
    Route::get('show/{id}', 'show')->middleware('permission:loans-show|loans-renew');
    Route::post('create', 'store')->middleware('permission:loans-create');
    Route::post('renew/{id}', 'renew')->middleware('permission:loans-renew');
    Route::post('approve/{id}', 'approve')->middleware('permission:loans-approve');
    Route::post('reject/{id}', 'reject')->middleware('permission:loans-approve');
});
