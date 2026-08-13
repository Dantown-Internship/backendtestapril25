<?php

namespace App\Actions\Expenses;

use App\Models\Expense;
use App\Models\User;
use App\Services\ExpenseListCache;
use Illuminate\Support\Facades\DB;

class DeleteExpense
{
    public function __construct(private readonly ExpenseListCache $cache) {}

    public function handle(User $actor, Expense $expense): void
    {
        DB::transaction(function () use ($actor, $expense): void {
            $lockedExpense = Expense::query()
                ->where('company_id', $actor->company_id)
                ->lockForUpdate()
                ->findOrFail($expense->id);

            $actor->auditLogs()->create([
                'company_id' => $lockedExpense->company_id,
                'action' => 'expense.deleted',
                'changes' => [
                    'old' => $this->snapshot($lockedExpense),
                    'new' => null,
                ],
            ]);

            $lockedExpense->delete();

            DB::afterCommit(fn () => $this->cache->invalidateCompany($lockedExpense->company_id));
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(Expense $expense): array
    {
        return [
            'id' => $expense->id,
            'company_id' => $expense->company_id,
            'user_id' => $expense->user_id,
            'title' => $expense->title,
            'amount' => $expense->amount,
            'category' => $expense->category,
        ];
    }
}
