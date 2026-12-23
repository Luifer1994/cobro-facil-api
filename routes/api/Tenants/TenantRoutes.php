<?php

use App\Http\Modules\Tenants\Controllers\TenantController;
use Illuminate\Support\Facades\Route;

// Solo el panel central: los permisos tenants-* existen en PermissionCatalog::CENTRAL y ningún negocio los tiene.
Route::prefix('tenants')->middleware('auth:api')->controller(TenantController::class)->group(function () {
    Route::get('get-all', 'getAll')->middleware('permission:tenants-list');
    Route::get('show/{id}', 'show')->middleware('permission:tenants-show|tenants-update');
    Route::post('create', 'store')->middleware('permission:tenants-create');
    Route::put('update/{id}', 'update')->middleware('permission:tenants-update');
});
