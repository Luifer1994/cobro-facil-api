<?php

use App\Http\Modules\Payments\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

// Los cobros son de la ruta activa (X-Route-ID).
Route::prefix('payments')->middleware(['auth:api', 'route.active'])->controller(PaymentController::class)->group(function () {
    Route::get('day', 'day')->middleware('permission:payments-create');
    Route::get('context/{loanId}', 'context')->middleware('permission:payments-create');
    Route::post('create', 'store')->middleware('permission:payments-create');
    Route::post('no-pay', 'noPay')->middleware('permission:payments-create');
    Route::get('visit-notes', 'visitNotes')->middleware('permission:payments-create');
    Route::post('visit-notes/create', 'storeVisitNote')->middleware('permission:payments-create');
    Route::get('get-all', 'getAll')->middleware('permission:payments-list');
    Route::get('summary', 'summary')->middleware('permission:payments-list');
    Route::get('show/{id}', 'show')->middleware('permission:payments-list|payments-create');
    Route::get('by-loan/{loanId}', 'byLoan')->middleware('permission:payments-list|loans-show');
    Route::post('void/{id}', 'void')->middleware('permission:payments-void');
});
