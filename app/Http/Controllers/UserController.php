<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Traits\HttpResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    use HttpResponse;

    public function index(Request $request): JsonResponse
    {
        $users = User::with('roles:id,name')
            ->where('company_id', $request->user()->company_id)
            ->latest()
            ->paginate(min($request->input('per_page', 15), 100));

        return $this->success($users);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'string', 'in:admin,manager,employee'],
        ]);

        $user = User::create([
            'company_id' => $request->user()->company_id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        $user->assignRole($validated['role']);

        $user->load('roles:id,name');

        return $this->createdResponse([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->roles->first()?->name,
        ], 'User created successfully');
    }

    public function update(Request $request, User $user): JsonResponse
    {
        if ($user->company_id !== $request->user()->company_id) {
            return $this->error('User not found', 404);
        }

        $validated = $request->validate([
            'role' => ['required', 'string', 'in:admin,manager,employee'],
        ]);

        $user->syncRoles([$validated['role']]);

        $user->load('roles:id,name');

        return $this->success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->roles->first()?->name,
        ], 'User role updated successfully');
    }
}
