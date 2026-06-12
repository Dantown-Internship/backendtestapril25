<?php

namespace App\Observers;

use App\Enums\AuditActionEnum;
use App\Models\AuditLog;
use App\Models\Expense;

class ExpenseObserver
{
    public function updating(Expense $expense) {

        AuditLog::create([
            'user_id' => auth()->id(),
            'company_id' => auth()->user()->company_id,
            'action' => AuditActionEnum::UPDATED,
            'changes' => [
                'old' => $expense->getOriginal(),
                'new' => $expense->getDirty(),
            ],
        ]);
    }

    public function deleting(Expense $expense) {

        AuditLog::create([
            'user_id' => auth()->id(),
            'company_id' => auth()->user()->company_id,
            'action' => AuditActionEnum::DELETED,
            'changes' => [
                'old' => $expense->toArray(),
            ],
        ]);
    }
}