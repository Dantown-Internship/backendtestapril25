<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('/login', LoginController::class);

    Route::middleware(['auth:sanctum'])->group(function (): void {
        Route::post('/logout', LogoutController::class);
        Route::post('/register', RegisterController::class)->middleware('role:Admin');
    });
});
