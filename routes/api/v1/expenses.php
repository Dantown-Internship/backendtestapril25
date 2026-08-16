<?php

use App\Http\Controllers\ExpenseController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('expenses')->group(function () {
    Route::get('/', [ExpenseController::class, 'index']);
    Route::post('/', [ExpenseController::class, 'store']);
    Route::get('/{expense}', [ExpenseController::class, 'show']);
    Route::put('/{expense}', [ExpenseController::class, 'update'])
        ->middleware('role:admin,manager');
    Route::delete('/{expense}', [ExpenseController::class, 'destroy'])
        ->middleware('role:admin');
});
