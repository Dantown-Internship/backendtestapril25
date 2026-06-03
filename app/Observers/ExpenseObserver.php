<?php

namespace App\Observers;

use App\Models\Expense;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Cache;

class ExpenseObserver
{
    /**
     * Handle the Expense "created" event.
     */
    public function created(Expense $expense): void
    {
        Cache::tags(['expenses', "company_{$expense->company_id}"])->flush();
    }

    /**
     * Handle the Expense "updated" event.
     */
    public function updated(Expense $expense): void
    {
        AuditLog::create([
            'user_id' => $expense->user_id,
            'company_id' => $expense->company_id,
            'action' => 'updated',
            'changes' => [
                'old' => $expense->getOriginal(),
                'new' => $expense->toArray(),
            ],
        ]);

        Cache::tags(['expenses', "company_{$expense->company_id}"])->flush();
    }

    /**
     * Handle the Expense "deleted" event.
     */
    public function deleted(Expense $expense): void
    {
        AuditLog::create([
            'user_id' => $expense->user_id,
            'company_id' => $expense->company_id,
            'action' => 'deleted',
            'changes' => [
                'old' => $expense->toArray(),
                'new' => null,
            ],
        ]);

        Cache::tags(['expenses', "company_{$expense->company_id}"])->flush();
    }
}
