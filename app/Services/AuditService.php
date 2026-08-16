<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Expense;

class AuditService
{
    public function logExpenseUpdated(Expense $expense, array $oldValues, array $newValues): AuditLog
    {
        $changes = [];

        foreach ($newValues as $key => $newValue) {
            if ($oldValues[$key] != $newValue) {
                $changes[$key] = [
                    'old' => $oldValues[$key],
                    'new' => $newValue,
                ];
            }
        }

        if (empty($changes)) {
            return new AuditLog;
        }

        return AuditLog::create([
            'company_id' => $expense->company_id,
            'user_id' => auth()->id(),
            'expense_id' => $expense->id,
            'action' => 'updated',
            'changes' => $changes,
        ]);
    }

    public function logExpenseDeleted(Expense $expense): AuditLog
    {
        return AuditLog::create([
            'company_id' => $expense->company_id,
            'user_id' => auth()->id(),
            'expense_id' => $expense->id,
            'action' => 'deleted',
            'changes' => $expense->toArray(),
        ]);
    }
}
