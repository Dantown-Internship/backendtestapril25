<?php

namespace App\Actions\Expenses;

use App\Models\Expense;
use App\Models\User;
use App\Services\ExpenseListCache;
use Illuminate\Support\Facades\DB;

class UpdateExpense
{
    public function __construct(private readonly ExpenseListCache $cache) {}

    /** @param array{title: string, amount: mixed, category: string} $attributes */
    public function handle(User $actor, Expense $expense, array $attributes): Expense
    {
        return DB::transaction(function () use ($actor, $expense, $attributes): Expense {
            $lockedExpense = Expense::query()
                ->where('company_id', $actor->company_id)
                ->lockForUpdate()
                ->findOrFail($expense->id);
            $old = $this->snapshot($lockedExpense);

            $lockedExpense->update($attributes);
            $lockedExpense->refresh();

            $actor->auditLogs()->create([
                'company_id' => $lockedExpense->company_id,
                'action' => 'expense.updated',
                'changes' => [
                    'old' => $old,
                    'new' => $this->snapshot($lockedExpense),
                ],
            ]);

            DB::afterCommit(fn () => $this->cache->invalidateCompany($lockedExpense->company_id));

            return $lockedExpense->load('user:id,name,email');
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
