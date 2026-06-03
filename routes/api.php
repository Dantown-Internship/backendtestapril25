<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ExpenseController;

// Public Routes (Or for creating the first admin)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected Routes
Route::middleware(['auth:sanctum', 'merge_company'])->group(function () {

    // Expense Management
    Route::get('/expenses', [ExpenseController::class, 'index']); // Employee, Manager, Admin
    Route::post('/expenses', [ExpenseController::class, 'store']); // Employee, Manager, Admin
    
    // Only Managers and Admins can update expenses
    Route::put('/expenses/{id}', [ExpenseController::class, 'update'])->middleware('role:manager,admin');
    
    // Only Admins can delete expenses
    Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy'])->middleware('role:admin');
    
    // User Management (Admins only)
    Route::middleware('role:admin')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{id}', [UserController::class, 'update']);
    });
});
