<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Enums\UserRole;
use App\Http\Requests\UserFormRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $company = $request->company;

        $users = $company->users()
            ->select(['id', 'name', 'email', 'role', 'created_at'])
            ->latest()
            ->paginate($request->per_page ?? 10);

        return UserResource::collection($users)->additional([
            'status' => true,
            'message' => 'Users retrieved successfully',
        ]);
    }

    public function store(UserFormRequest $request)
    {
        $company = $request->company;

        $data = $request->validated();
        $data['password'] = bcrypt($data['password']);

        $user = $company->users()->create($data);

        return response()->json([
            'status' => true,
            'message' => 'User created successfully',
            'user' => new UserResource($user),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $request->validate(['role' => ['required', Rule::enum(UserRole::class)]]);
        
        $company = $request->company;
        $user = $company->users()->findOrFail($id);

        $user->update(['role' => $request->role]);

        return response()->json([
            'status' => true,
            'message' => 'User updated successfully',
            'user' => new UserResource($user),
        ]);
    }
}
