<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\Expense;
use Illuminate\Support\Facades\Auth;

class ExpenseObserver
{
    /**
     * Handle the Expense "updated" event.
     */
    public function updated(Expense $expense): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'company_id' => $expense->company_id,
            'action' => 'updated',
            'changes' => [
                'old' => $expense->getOriginal(),
                'new' => $expense->getChanges(),
            ],
        ]);
    }

    /**
     * Handle the Expense "deleted" event.
     */
    public function deleted(Expense $expense): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'company_id' => $expense->company_id,
            'action' => 'deleted',
            'changes' => [
                'old' => $expense->getOriginal(),
                'new' => null,
            ],
        ]);
    }
}
