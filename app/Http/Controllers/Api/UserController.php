<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\IndexUserRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;

final class UserController extends Controller
{
    public function __construct(private readonly UserService $userService) {}

    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $users = User::query()->with('company')->latest()->paginate( 15);

        return $this->respondWithCollection(UserResource::collection($users), 'Users retrieved successfully.');
    }

    /**
     * Create a new user.
     *
     * @param  StoreUserRequest  $request
     * @return JsonResponse
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->userService->create($request->validated());

        return $this->respondWithResource(UserResource::make($user), 'User created successfully.', 201);
    }


    /**
     * Update a user's role.
     *
     * @param  UpdateUserRequest  $request
     * @param  User  $user
     * @return JsonResponse
     */
    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $user = $this->userService->updateRole($user, RoleEnum::from($request->validated('role')));

        return $this->respondWithResource(UserResource::make($user), 'User role updated successfully.');
    }
}
