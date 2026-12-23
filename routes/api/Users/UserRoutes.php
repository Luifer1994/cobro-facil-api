<?php

use App\Http\Modules\Users\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('users')->middleware('auth:api')->controller(UserController::class)->group(function () {
    Route::get('get-all', 'getAll')->middleware('permission:users-list|routes-create|routes-update|payment-methods-create|payment-methods-update');
    Route::get('show/{id}', 'show')->middleware('permission:users-show|users-update');
    Route::post('create', 'store')->middleware('permission:users-create');
    Route::put('update/{id}', 'update')->middleware('permission:users-update');
});
