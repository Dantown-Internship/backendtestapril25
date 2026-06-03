<?php

declare(strict_types=1);

namespace App\Traits;

use App\Enums\AuditActionEnum;
use App\Models\AuditLog;
use App\Models\Expense;
use Illuminate\Support\Facades\Auth;

trait LogActivity
{
    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    protected function logExpenseUpdated(Expense $expense, array $old, array $new): AuditLog
    {
        return $this->logActivity(
            AuditActionEnum::Updated,
            $expense,
            [
                'expense_id' => $expense->id,
                'old' => $old,
                'new' => $new,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $old
     */
    protected function logExpenseDeleted(Expense $expense, array $old): AuditLog
    {
        return $this->logActivity(
            AuditActionEnum::Deleted,
            $expense,
            [
                'expense_id' => $expense->id,
                'old' => $old,
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function expenseAuditSnapshot(Expense $expense): array
    {
        return $expense->only(['title', 'amount', 'category']);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function logActivity(AuditActionEnum $action, Expense $expense, array $changes): AuditLog
    {
        $user = Auth::user();

        return AuditLog::query()->create([
            'user_id' => $user->id,
            'company_id' => $expense->company_id,
            'action' => $action->value,
            'changes' => $changes,
        ]);
    }
}
