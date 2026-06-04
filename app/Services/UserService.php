<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserService
{
    /**
     * Retrieve paginated users.
     */
    public function getUsers()
    {
        return User::paginate(15);
    }

    /**
     * Create a new user for a specific company.
     */
    public function createUser(array $data, $companyId)
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'company_id' => $companyId,
            'role' => $data['role'],
        ]);
    }

    /**
     * Update a user's role.
     */
    public function updateUserRole(User $user, $role)
    {
        $user->update([
            'role' => $role,
        ]);

        return $user;
    }
}
