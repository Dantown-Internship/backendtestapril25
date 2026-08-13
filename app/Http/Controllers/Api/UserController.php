<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User;

class UserController extends Controller
{
    public function index()
    {
        return UserResource::collection(User::latest()->paginate(15));
    }

    public function store(StoreUserRequest $request)
    {
        $user = $request->user()->company->users()->create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'role' => $request->role,
        ]);

        return UserResource::make($user)->response()->setStatusCode(201);
    }

    public function update(UpdateUserRoleRequest $request, User $user)
    {
        $user->update(['role' => $request->role]);

        return UserResource::make($user);
    }
}
