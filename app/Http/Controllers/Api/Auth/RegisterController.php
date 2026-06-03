<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Resources\UserResource;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;

final class RegisterController extends Controller
{
    public function __construct(
        private readonly UserService $userService,
    ) {}

    /**
     * Register a new user and return a token.
     *
     * @param  StoreUserRequest  $request
     * @return JsonResponse
     */
    public function __invoke(StoreUserRequest $request): JsonResponse
    {
        $user = $this->userService->create($request->validated());

        return $this->respondWithResource(
            UserResource::make($user),
            'User registered successfully.',
            201,
        );
    }
}
