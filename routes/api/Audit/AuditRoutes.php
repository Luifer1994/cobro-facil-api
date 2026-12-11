<?php

use App\Http\Modules\Audit\Controllers\AuditLogController;
use Illuminate\Support\Facades\Route;

// Bitácora: solo lectura, solo con señal, solo quien administra (super admin en la plataforma, Administrador en el negocio).
Route::prefix('audit')->middleware('auth:api')->controller(AuditLogController::class)->group(function () {
    Route::get('get-all', 'getAll')->middleware('permission:audit-list');
    Route::get('summary', 'summary')->middleware('permission:audit-list');
});
