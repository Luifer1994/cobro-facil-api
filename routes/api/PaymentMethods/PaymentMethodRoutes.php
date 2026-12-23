<?php

use App\Http\Modules\PaymentMethods\Controllers\PaymentMethodController;
use Illuminate\Support\Facades\Route;

// update va por POST: lleva el logo y el QR (multipart) y PHP no lee archivos en PUT.
Route::prefix('payment-methods')->middleware('auth:api')->controller(PaymentMethodController::class)->group(function () {
    Route::get('get-all', 'getAll')->middleware('permission:payment-methods-list');
    Route::get('show/{id}', 'show')->middleware('permission:payment-methods-show|payment-methods-update');
    Route::post('create', 'store')->middleware('permission:payment-methods-create');
    Route::post('update/{id}', 'update')->middleware('permission:payment-methods-update');
    // Sus propias cuentas (su Nequi, su banco): las registra el mismo usuario.
    Route::get('mine', 'mine')->middleware('permission:cash-own');
    Route::post('mine/create', 'storeMine')->middleware('permission:cash-own');
    Route::post('mine/update/{id}', 'updateMine')->middleware('permission:cash-own');
});
