<?php

use App\Http\Modules\Clients\Controllers\ClientController;
use Illuminate\Support\Facades\Route;

Route::prefix('clients')->middleware('auth:api')->controller(ClientController::class)->group(function () {
    Route::get('get-all', 'getAll')->middleware('permission:clients-list');
    // Crédito y cobro también buscan y registran clientes sin tener el módulo Clientes.
    Route::get('find-by-document/{document}', 'findByDocument')->middleware('permission:clients-create|clients-update|clients-show|loans-create');
    Route::get('show/{id}', 'show')->middleware('permission:clients-show|clients-update|loans-create|loans-renew');
    Route::get('pay-history/{id}', 'payHistory')->middleware('permission:clients-show');
    Route::post('create', 'store')->middleware('permission:clients-create|loans-create');
    // Por POST y multipart: puede llevar fotos.
    Route::post('update/{id}', 'update')->middleware('permission:clients-update');
    // Al cobrar, el cobrador marca la casa de quien aún no tiene pin.
    Route::post('location/{id}', 'saveLocation')->middleware('permission:clients-update|payments-create');
});
