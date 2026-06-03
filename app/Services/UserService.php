<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\RoleEnum;
use App\Models\User;

final class UserService
{
    /**
     * @param  array{name: string, email: string, password: string, role: string}  $data
     */
    public function create(array $data): User
    {
        return User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => RoleEnum::from($data['role']),
        ])->load('company');
    }

    public function updateRole(User $user, RoleEnum $role): User
    {
        $user->update(['role' => $role]);

        return $user->refresh()->load('company');
    }
}
