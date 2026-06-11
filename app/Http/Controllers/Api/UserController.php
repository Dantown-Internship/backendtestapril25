<?php

namespace App\Http\Controllers\Api;

use App\DataTables\UserDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index(Request $request, UserDataTable $dataTable): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $users = $dataTable->paginate($request);

        // resolve() maps the page items through UserResource (uuid-only) before
        // formatPaginateResponseData() reads them — raw models would leak id and
        // company_id. The clone mirrors ExpenseController, where mutating the
        // paginator would poison the cached instance; harmless here (no cache)
        // and keeps the pattern safe if user lists are ever cached.
        return $this->sendSuccessResponse('Users retrieved', $this->formatPaginateResponseData(
            'users',
            (clone $users)->setCollection(collect(UserResource::collection($users->getCollection())->resolve()))
        ));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        $user = User::create([
            ...$request->validated(),
            'company_id' => $request->user()->company_id,
        ]);

        return $this->sendSuccessResponse('User created', ['user' => new UserResource($user)], 201);
    }

    public function update(UpdateUserRequest $request, string $uuid): JsonResponse
    {
        // Manual scoped lookup (not implicit binding): a foreign-company uuid
        // must yield 404 rather than resolve and then 403, to avoid leaking existence.
        $user = User::where('company_id', $request->user()->company_id)
            ->where('uuid', $uuid)
            ->firstOrFail();

        Gate::authorize('update', $user);

        $user->update(['role' => $request->validated('role')]);

        return $this->sendSuccessResponse('User updated', ['user' => new UserResource($user)]);
    }
}
