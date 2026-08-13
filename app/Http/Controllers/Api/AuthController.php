<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Authenticate a user and issue a Sanctum token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        // The web guard deliberately — it is the Eloquent (users-table)
        // guard, regardless of which guard the current request defaults to.
        if (! Auth::guard('web')->attempt($request->only('email', 'password'))) {
            return ApiResponse::error('The provided credentials are incorrect.', 401);
        }

        $user = Auth::guard('web')->user();
        $token = $user->createToken('api-token')->plainTextToken;

        return ApiResponse::success([
            'user' => new UserResource($user),
            'token' => $token,
        ], 'Login successful.');
    }

    /**
     * Register a user in the authenticated admin's company.
     *
     * The company_id is pinned from the acting admin — never from input —
     * so a company can only ever create users for itself.
     */
    public function register(StoreUserRequest $request): JsonResponse
    {
        $user = User::create($request->validated() + [
            'company_id' => $request->user()->company_id,
        ]);

        return ApiResponse::success(new UserResource($user), 'User registered.', 201);
    }

    /**
     * Revoke the token presented with the current request.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::success(message: 'Logged out.');
    }
}
