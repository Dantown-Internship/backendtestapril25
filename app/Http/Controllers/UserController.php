<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    public function __construct(private readonly UserService $userService) {}

    public function index(): JsonResponse
    {
        return response()->json(
            $this->userService->getUsers()
        );
    }

    public function store(StoreUserRequest $request): JsonResponse 
    {
        return response()->json([
            'message' => 'User created successfully',
            'data' => $this->userService->create($request->validated()),
        ], 201);
    }

    public function update(UpdateUserRequest $request,User $user): JsonResponse 
    {
        return response()->json([
            'message' => 'User updated successfully',
            'data' => $this->userService
                ->update(
                    $user,
                    $request->validated()
                ),
        ]);
    }
}