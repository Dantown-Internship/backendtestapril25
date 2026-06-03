<?php

declare(strict_types=1);

use App\Http\Controllers\Api\ExpenseController;
use Illuminate\Support\Facades\Route;

Route::prefix('expenses')->middleware(['auth:sanctum'])->group(function (): void {
    
        Route::middleware('role:Admin,Manager,Employee')->group(function (): void {
            Route::get('/', [ExpenseController::class, 'index']);
            Route::post('/', [ExpenseController::class, 'store']);
        });

        Route::middleware('role:Admin,Manager')->group(function (): void {
            Route::put('/{expense}', [ExpenseController::class, 'update']);
        });

        Route::middleware('role:Admin')->group(function (): void {
            Route::delete('/{expense}', [ExpenseController::class, 'destroy']);
        });
    });
