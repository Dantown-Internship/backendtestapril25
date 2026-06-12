<?php

namespace App\Services;

use App\Models\Expense;
use Illuminate\Support\Facades\Cache;

class ExpenseService
{
    public function list(array $filters)
    {
        return Cache::remember(
            'expenses_'.auth()->id(),
            now()->addMinutes(10),
            fn () => Expense::query()
                ->with(['user','company'])
                ->when(
                    $filters['search'] ?? null,
                    fn ($query, $search) => $query->where(
                        fn ($query) => $query->where('title', 'like', "%{$search}%")
                            ->orWhere('category', 'like', "%{$search}%")
                    )
                )
                ->paginate()
        );
    }

    public function create(array $data): Expense
    {
        $data['company_id'] = auth()->user()->company_id;

        $data['user_id'] = auth()->id();

        return Expense::create($data);
    }

    public function update(Expense $expense, array $data): Expense
    {
        $expense->update($data);

        return $expense->refresh();
    }

    public function delete(Expense $expense): void 
    {
        $expense->delete();
    }
}