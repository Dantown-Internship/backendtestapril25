<?php

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('role:Admin');

    Route::get('/expenses', [ExpenseController::class, 'index']);
    Route::post('/expenses', [ExpenseController::class, 'store']);
    Route::put('/expenses/{id}', [ExpenseController::class, 'update'])->middleware('role:Admin,Manager');
    Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy'])->middleware('role:Admin');

    Route::get('/users', [UserController::class, 'index'])->middleware('role:Admin');
    Route::post('/users', [UserController::class, 'store'])->middleware('role:Admin');
    Route::put('/users/{id}', [UserController::class, 'update'])->middleware('role:Admin');

    Route::get('/audit-logs', AuditLogController::class)->middleware('role:Admin');
});
