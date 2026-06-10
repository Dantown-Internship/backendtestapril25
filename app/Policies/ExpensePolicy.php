<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

class ExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Expense $expense): bool
    {
        return $user->company_id === $expense->company_id && $user->canManageExpenses();
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $user->company_id === $expense->company_id && $user->isAdmin();
    }
}
