<?php

namespace App\Services;

use App\Models\Expense;
use Illuminate\Support\Facades\Cache;

class ExpenseService
{
    /**
     * Retrieve paginated and cached expenses.
     */
    public function getExpenses($companyId, $search, $page)
    {
        $cacheKey = "expenses_{$companyId}_page_{$page}_search_{$search}";
        
        if (Cache::supportsTags()) {
            return Cache::tags(["company_{$companyId}_expenses"])->remember($cacheKey, 600, function() use ($search) {
                return $this->getExpensesQuery($search);
            });
        }
        
        return Cache::remember($cacheKey, 60, function() use ($search) {
            return $this->getExpensesQuery($search);
        });
    }

    private function getExpensesQuery($search)
    {
        $query = Expense::with('user');
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }
        
        return $query->paginate(15);
    }

    /**
     * Create a new expense.
     */
    public function createExpense(array $data, $companyId, $userId)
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

    /**
     * Update an existing expense.
     */
    public function updateExpense(Expense $expense, array $data, $companyId)
    {
        $expense->update($data);

        $this->clearCache($companyId);

        return $expense;
    }

    /**
     * Delete an expense.
     */
    public function deleteExpense(Expense $expense, $companyId)
    {
        $expense->delete();
        
        $this->clearCache($companyId);
    }

    private function clearCache($companyId)
    {
        if (Cache::supportsTags()) {
            Cache::tags(["company_{$companyId}_expenses"])->flush();
        }
    }
}
