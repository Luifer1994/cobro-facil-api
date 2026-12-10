<?php

use App\Http\Modules\CollectionRoutes\Controllers\CollectionRouteController;
use Illuminate\Support\Facades\Route;

Route::prefix('routes')->middleware('auth:api')->controller(CollectionRouteController::class)->group(function () {
    Route::get('get-all', 'getAll')->middleware('permission:routes-list');
    Route::get('show/{id}', 'show')->middleware('permission:routes-show');
    Route::post('create', 'store')->middleware('permission:routes-create');
    Route::put('update/{id}', 'update')->middleware('permission:routes-update');
});
