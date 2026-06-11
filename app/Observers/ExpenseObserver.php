<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\Expense;
use App\Support\ExpenseCache;

class ExpenseObserver
{
    public function created(Expense $expense): void
    {
        ExpenseCache::bump($expense->company_id);
    }

    public function updated(Expense $expense): void
    {
        $changes = collect($expense->getChanges())->except(['updated_at']);

        if ($changes->isNotEmpty()) {
            AuditLog::create([
                'user_id' => auth()->id(),
                'company_id' => $expense->company_id,
                'action' => 'updated',
                'changes' => [
                    'old' => collect($expense->getOriginal())->only($changes->keys())->all(),
                    'new' => $changes->all(),
                ],
            ]);
        }

        ExpenseCache::bump($expense->company_id);
    }

    public function deleted(Expense $expense): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'company_id' => $expense->company_id,
            'action' => 'deleted',
            'changes' => ['old' => $expense->getOriginal(), 'new' => null],
        ]);

        ExpenseCache::bump($expense->company_id);
    }
}
