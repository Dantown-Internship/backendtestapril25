<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\Expense;
use Illuminate\Support\Facades\Auth;

class ExpenseObserver
{
    public function updated(Expense $expense): void
    {
        $changes = $expense->getChanges();
        unset($changes['updated_at']);

        if (empty($changes)) {
            return;
        }

        $old = array_intersect_key($expense->getOriginal(), $changes);

        $this->log($expense, 'updated', ['old' => $old, 'new' => $changes]);
    }

    public function deleted(Expense $expense): void
    {
        $this->log($expense, 'deleted', ['old' => $expense->getOriginal(), 'new' => null]);
    }

    protected function log(Expense $expense, string $action, array $changes): void
    {
        AuditLog::create([
            'company_id' => $expense->company_id,
            'user_id' => Auth::id(),
            'action' => $action,
            'changes' => $changes,
        ]);
    }
}
