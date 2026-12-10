<?php

use App\Http\Modules\Clients\Controllers\ClientController;
use Illuminate\Support\Facades\Route;

Route::prefix('clients')->middleware('auth:api')->controller(ClientController::class)->group(function () {
    Route::get('get-all', 'getAll')->middleware('permission:clients-list');
    Route::get('find-by-document/{document}', 'findByDocument')->middleware('permission:clients-create|clients-show');
    Route::get('show/{id}', 'show')->middleware('permission:clients-show');
    Route::post('create', 'store')->middleware('permission:clients-create');
    // Por POST y multipart: puede llevar fotos.
    Route::post('update/{id}', 'update')->middleware('permission:clients-update');
});
