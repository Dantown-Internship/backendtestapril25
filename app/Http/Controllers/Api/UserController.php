<?php

namespace App\Http\Controllers\Api;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends BaseController
{
    /**
     * Get all users for the company (Admin only)
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Only Admins can list users
        if ($user->role !== 'Admin') {
            return $this->errorResponse('Unauthorized', 403);
        }

        $users = User::where('company_id', $user->company_id)
            ->with('company:id,name')
            ->paginate(15);

        return $this->successResponse($users, 'Users retrieved successfully');
    }

    /**
     * Add a new user (Admin only)
     */
    public function store(Request $request)
    {
        $user = $request->user();

        // Only Admins can create users
        if ($user->role !== 'Admin') {
            return $this->errorResponse('Unauthorized', 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:Admin,Manager,Employee',
        ]);

        $newUser = User::create([
            'company_id' => $user->company_id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        // Log the action
        AuditLog::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'action' => 'create',
            'changes' => json_encode(['user_created' => $newUser->toArray()]),
        ]);

        return $this->successResponse($newUser, 'User created successfully', 201);
    }

    /**
     * Update user role (Admin only)
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();

        // Only Admins can update user roles
        if ($user->role !== 'Admin') {
            return $this->errorResponse('Unauthorized', 403);
        }

        $targetUser = User::find($id);

        if (!$targetUser) {
            return $this->errorResponse('User not found', 404);
        }

        // Check company access
        if ($targetUser->company_id !== $user->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $validated = $request->validate([
            'role' => 'required|in:Admin,Manager,Employee',
        ]);

        $oldUser = $targetUser->toArray();
        $targetUser->update($validated);

        // Log the action
        AuditLog::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'action' => 'update',
            'changes' => json_encode(['old' => $oldUser, 'new' => $targetUser->toArray()]),
        ]);

        return $this->successResponse($targetUser, 'User updated successfully');
    }

    /**
     * Delete a user (Admin only)
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        // Only Admins can delete users
        if ($user->role !== 'Admin') {
            return $this->errorResponse('Unauthorized', 403);
        }

        $targetUser = User::find($id);

        if (!$targetUser) {
            return $this->errorResponse('User not found', 404);
        }

        // Check company access
        if ($targetUser->company_id !== $user->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        // Prevent self-deletion
        if ($targetUser->id === $user->id) {
            return $this->errorResponse('Cannot delete your own account', 400);
        }

        $userData = $targetUser->toArray();

        // Log the action
        AuditLog::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'action' => 'delete',
            'changes' => json_encode(['user_deleted' => $userData]),
        ]);

        $targetUser->delete();

        return $this->successResponse(null, 'User deleted successfully');
    }
}
