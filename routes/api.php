<?php

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\UserController;
use App\Http\Resources\UserResource;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Token-based routes (Sanctum). The `api` middleware group (throttle:api)
| is applied automatically by the api: route registration in
| bootstrap/app.php. All routes live under the v1 version prefix.
|
*/

Route::prefix('v1')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware(['auth:sanctum', 'role:Admin']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', function (Request $request) {
            return ApiResponse::success(new UserResource($request->user()), 'Authenticated user.');
        });

        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/expenses', [ExpenseController::class, 'index']);
        Route::post('/expenses', [ExpenseController::class, 'store']);
        Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])
            ->middleware('role:Manager,Admin');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])
            ->middleware('role:Manager,Admin');
        Route::post('/expenses/{id}/restore', [ExpenseController::class, 'restore'])
            ->middleware('role:Admin');

        Route::get('/users', [UserController::class, 'index'])
            ->middleware('role:Manager,Admin');
        Route::post('/users', [UserController::class, 'store'])
            ->middleware('role:Manager,Admin');
        Route::put('/users/{user}', [UserController::class, 'updateRole'])
            ->middleware('role:Admin');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])
            ->middleware('role:Admin');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('role:Admin');
    });
});
