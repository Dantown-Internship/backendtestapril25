<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * List the authenticated user's company users (Managers & Admins).
     *
     * The tenant scope on User guarantees only this company's rows appear.
     */
    public function index(): JsonResponse
    {
        return ApiResponse::success(
            UserResource::collection(User::paginate(15)),
            'Users retrieved.'
        );
    }

    /**
     * Create a user in the authenticated user's company (Managers & Admins).
     *
     * Same shape as registration: company_id is pinned from the acting
     * user, never accepted from input. Managers may assign Employee or
     * Manager roles only — never Admin.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->user()->role === Role::Manager
            && ($data['role'] ?? Role::Employee->value) === Role::Admin->value) {
            abort(403, 'Managers cannot create Admin users.');
        }

        $user = User::create($data + [
            'company_id' => $request->user()->company_id,
        ]);

        return ApiResponse::success(new UserResource($user), 'User created.', 201);
    }

    /**
     * Update a user's role (Admin only).
     *
     * Cross-company users resolve to 404 through the tenant scope on the
     * route-model binding; changing your own role is blocked so an admin
     * cannot lock themselves out of their tenant.
     */
    public function updateRole(UpdateUserRoleRequest $request, User $user): JsonResponse
    {
        abort_if($user->is($request->user()), 403, 'You cannot change your own role.');

        $user->update(['role' => $request->validated('role')]);

        return ApiResponse::success(new UserResource($user), 'User role updated.');
    }

    /**
     * Soft-delete a user (Admin only).
     *
     * Deleting your own account is blocked — an admin cannot remove
     * themselves from their tenant. Soft-deleted users can no longer log
     * in; their audit history is preserved (nullable user_id).
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_if($user->is($request->user()), 403, 'You cannot delete your own account.');

        $user->delete();

        return ApiResponse::success(message: 'User deleted.');
    }
}
