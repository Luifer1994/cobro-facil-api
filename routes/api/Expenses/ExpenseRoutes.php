<?php

use App\Http\Modules\Expenses\Controllers\ExpenseController;
use Illuminate\Support\Facades\Route;

// Los gastos son de la ruta activa (X-Route-ID). Las categorías son del negocio.
Route::prefix('expenses')->middleware(['auth:api', 'route.active'])->controller(ExpenseController::class)->group(function () {
    Route::get('get-all', 'getAll')->middleware('permission:expenses-list');
    Route::get('summary', 'summary')->middleware('permission:expenses-list|expenses-create');
    Route::post('create', 'store')->middleware('permission:expenses-create');
    Route::post('void/{id}', 'void')->middleware('permission:expenses-void');
});

Route::prefix('expense-categories')->middleware(['auth:api'])->controller(ExpenseController::class)->group(function () {
    Route::get('get-all', 'categories')->middleware('permission:expenses-create|expenses-list|expense-categories-manage');
    Route::post('create', 'storeCategory')->middleware('permission:expense-categories-manage');
    Route::post('update/{id}', 'updateCategory')->middleware('permission:expense-categories-manage');
});
