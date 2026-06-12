<?php

use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;


Route::post('/login', LoginController::class);

Route::middleware(['auth:sanctum'])->group(function () {

    Route::apiResource('expenses', ExpenseController::class);

    Route::middleware('role:ADMIN')->group(function () {
        Route::apiResource('users', UserController::class);

        Route::post('/register', RegisterController::class);
    });
});