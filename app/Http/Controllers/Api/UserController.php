<?php

namespace App\Http\Controllers\Api;

use App\Actions\Users\UpdateUserRole;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $users = request()->user()
            ->company
            ->users()
            ->with('company')
            ->orderBy('id')
            ->paginate(15);

        return UserResource::collection($users);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $request->user()->company->users()->create($request->safe()->except('company_id'));

        return (new UserResource($user->load('company')))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpdateUserRoleRequest $request,
        User $tenantUser,
        UpdateUserRole $updateUserRole,
    ): UserResource {
        $user = $updateUserRole->handle(
            $tenantUser,
            UserRole::from($request->validated('role')),
        );

        return new UserResource($user);
    }
}
