<?php

use App\Http\Modules\PaymentMethods\Controllers\PaymentMethodController;
use Illuminate\Support\Facades\Route;

// update va por POST: lleva el logo y el QR (multipart) y PHP no lee archivos en PUT.
Route::prefix('payment-methods')->middleware('auth:api')->controller(PaymentMethodController::class)->group(function () {
    Route::get('get-all', 'getAll')->middleware('permission:payment-methods-list');
    Route::get('show/{id}', 'show')->middleware('permission:payment-methods-show');
    Route::get('image/{id}/{image}', 'image')->whereIn('image', ['logo', 'qr'])->middleware('permission:payment-methods-list');
    Route::post('create', 'store')->middleware('permission:payment-methods-create');
    Route::post('update/{id}', 'update')->middleware('permission:payment-methods-update');
});
