<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CreateLoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Support\Facades\Auth;

final class LoginController extends Controller
{
    /**
     * Login the user and return a token.
     */
    public function __invoke(CreateLoginRequest $request)
    {
        $credentials = $request->validated();

        if (! Auth::attempt($credentials)) {
            return $this->errorResponse('The provided login details are incorrect.', [], 401);
        }

        $user = Auth::user()->load('company');
        $token = $user->createToken($request->userAgent() ?? 'api-token')->plainTextToken;

        return $this->successResponse('Logged in successfully', [
            'token' => $token,
            'user' => UserResource::make($user),
        ]);
    }
}
