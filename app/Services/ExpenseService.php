<?php

namespace App\Services;

use App\Models\Expense;
use Brick\Money\Money;
use Illuminate\Support\Facades\Cache;

class ExpenseService
{
    public function getExpenses(int $companyId, string $search, int $page)
    {
        $cacheKey = "expenses_{$companyId}_page_{$page}_search_{$search}";

        if (Cache::supportsTags()) {
            return Cache::tags(["company_{$companyId}_expenses"])->remember($cacheKey, 600, function () use ($search) {
                return $this->buildExpensesQuery($search);
            });
        }

        return Cache::remember($cacheKey, 60, function () use ($search) {
            return $this->buildExpensesQuery($search);
        });
    }

    private function buildExpensesQuery(string $search)
    {
        $query = Expense::with('user');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        return $query->paginate(15);
    }

    public function createExpense(array $data, int $companyId, int $userId)
    {
        $expense = Expense::create([
            'company_id' => $companyId,
            'user_id' => $userId,
            'title' => $data['title'],
            'amount' => $data['amount'],
            'category' => $data['category'],
        ]);

        $this->clearCache($companyId);

        return $expense;
    }

    public function updateExpense(Expense $expense, array $data, int $companyId)
    {
        $expense->update($data);

        $this->clearCache($companyId);

        return $expense->fresh();
    }

    public function deleteExpense(Expense $expense, int $companyId)
    {
        $expense->delete();

        $this->clearCache($companyId);
    }

    private function clearCache(int $companyId)
    {
        if (Cache::supportsTags()) {
            Cache::tags(["company_{$companyId}_expenses"])->flush();
        }
    }
}
