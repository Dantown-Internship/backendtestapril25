<?php

declare(strict_types=1);

use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return UserResource::make($request->user()->load('company'))
        ->additional([
            'status' => true,
            'message' => null,
        ]);
});

require __DIR__.'/api/auth.php';
require __DIR__.'/api/expense.php';
require __DIR__.'/api/user.php';
