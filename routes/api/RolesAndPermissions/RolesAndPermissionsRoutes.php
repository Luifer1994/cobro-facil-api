<?php

use App\Http\Modules\RolesAndPermissions\Controllers\PermissionController;
use App\Http\Modules\RolesAndPermissions\Controllers\RoleController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')->group(function () {
    Route::prefix('roles')->controller(RoleController::class)->group(function () {
        Route::get('get-all', 'getAll')->middleware('permission:roles-list');
        Route::get('show/{id}', 'show')->middleware('permission:roles-show');
        Route::post('create', 'store')->middleware('permission:roles-create');
        Route::put('update/{id}', 'update')->middleware('permission:roles-update');
    });

    Route::get('permissions/get-all', [PermissionController::class, 'getAll'])->middleware('permission:roles-list');
});
