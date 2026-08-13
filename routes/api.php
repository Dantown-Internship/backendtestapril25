<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\UserController;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::bind('tenantUser', function (string $value): User {
        return User::query()
            ->where('company_id', request()->user()->company_id)
            ->findOrFail($value);
    });

    Route::bind('tenantExpense', function (string $value): Expense {
        return Expense::query()
            ->where('company_id', request()->user()->company_id)
            ->findOrFail($value);
    });

    Route::get('/expenses', [ExpenseController::class, 'index']);
    Route::post('/expenses', [ExpenseController::class, 'store']);
    Route::put('/expenses/{tenantExpense}', [ExpenseController::class, 'update']);
    Route::delete('/expenses/{tenantExpense}', [ExpenseController::class, 'destroy']);

    Route::middleware('role:Admin')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register']);
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{tenantUser}', [UserController::class, 'update']);
    });
});
