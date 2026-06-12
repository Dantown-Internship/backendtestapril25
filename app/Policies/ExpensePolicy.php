<?php

namespace App\Policies;

use App\Enums\UserRoleEnum;
use App\Models\User;
use App\Models\Expense;

class ExpensePolicy
{
    public function viewAny(User $user): bool 
    {
        return true;
    }

    public function view(User $user, Expense $expense): bool 
    {
        return $user->company_id === $expense->company_id;
    }

    public function create(User $user): bool 
    {
        return true;
    }

    public function update(User $user,Expense $expense): bool 
    {
        return in_array(
            $user->role,
            [
                UserRoleEnum::ADMIN->value,
                UserRoleEnum::MANAGER->value,
            ]
        )
        && $user->company_id === $expense->company_id;
    }

    public function delete(User $user,Expense $expense): bool 
    {
        return $user->role === UserRoleEnum::ADMIN->value
            && $user->company_id === $expense->company_id;
    }
}