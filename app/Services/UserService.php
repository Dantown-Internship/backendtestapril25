<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function getUsers()
    {
        return User::paginate(15);
    }

    public function createUser(array $data, int $companyId)
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'company_id' => $companyId,
            'role' => Role::from($data['role'])->value,
        ]);
    }

    public function updateUserRole(User $user, string $role)
    {
        $user->update([
            'role' => Role::from($role)->value,
        ]);

        return $user;
    }
}
