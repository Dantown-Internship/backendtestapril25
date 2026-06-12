<?php

namespace App\Policies;

use App\Enums\UserRoleEnum;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool 
    {
        return $user->role === UserRoleEnum::ADMIN->value;
    }

    public function create(User $user): bool 
    {
        return $user->role === UserRoleEnum::ADMIN->value;
    }

    public function update(User $user,User $targetUser): bool 
    {
        return $user->role === UserRoleEnum::ADMIN->value
            && $user->company_id === $targetUser->company_id;
    }

    public function view(User $user,User $targetUser): bool 
    {
        return $user->company_id === $targetUser->company_id;
    }
}