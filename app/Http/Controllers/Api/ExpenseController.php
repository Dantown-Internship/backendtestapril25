<?php

namespace App\Http\Controllers\Api;

use App\Models\AuditLog;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ExpenseController extends BaseController
{
    /**
     * Get all expenses for the user's company
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = $request->get('query');
        $category = $request->get('category');
        $perPage = $request->get('per_page', 15);

        $cacheKey = "expenses_company_{$user->company_id}_page_{$request->get('page', 1)}";

        $expenses = Cache::remember($cacheKey, 3600, function () use ($user, $query, $category, $perPage) {
            $expensesQuery = Expense::where('company_id', $user->company_id)
                ->with('user:id,name,email')
                ->with('company:id,name');

            if ($query) {
                $expensesQuery->where('title', 'like', "%{$query}%");
            }

            if ($category) {
                $expensesQuery->where('category', $category);
            }

            return $expensesQuery->paginate($perPage);
        });

        return $this->successResponse($expenses, 'Expenses retrieved successfully');
    }

    /**
     * Create a new expense
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'category' => 'required|string|max:255',
        ]);

        $expense = Expense::create([
            'company_id' => $user->company_id,
            'user_id' => $user->id,
            'title' => $validated['title'],
            'amount' => $validated['amount'],
            'category' => $validated['category'],
        ]);

        // Log the action
        AuditLog::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'action' => 'create',
            'changes' => json_encode(['created' => $expense->toArray()]),
        ]);

        // Clear cache
        $this->clearExpenseCache($user->company_id);

        return $this->successResponse($expense, 'Expense created successfully', 201);
    }

    /**
     * Update an expense
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $expense = Expense::find($id);

        if (!$expense) {
            return $this->errorResponse('Expense not found', 404);
        }

        // Check company access
        if ($expense->company_id !== $user->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        // Check role - only Managers and Admins can update
        if (!in_array($user->role, ['Manager', 'Admin'])) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'amount' => 'sometimes|numeric|min:0.01',
            'category' => 'sometimes|string|max:255',
        ]);

        $oldExpense = $expense->toArray();
        $expense->update($validated);

        // Log the action
        AuditLog::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'action' => 'update',
            'changes' => json_encode(['old' => $oldExpense, 'new' => $expense->toArray()]),
        ]);

        // Clear cache
        $this->clearExpenseCache($user->company_id);

        return $this->successResponse($expense, 'Expense updated successfully');
    }

    /**
     * Delete an expense
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $expense = Expense::find($id);

        if (!$expense) {
            return $this->errorResponse('Expense not found', 404);
        }

        // Check company access
        if ($expense->company_id !== $user->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        // Check role - only Admins can delete
        if ($user->role !== 'Admin') {
            return $this->errorResponse('Unauthorized', 403);
        }

        $expenseData = $expense->toArray();

        // Log the action
        AuditLog::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'action' => 'delete',
            'changes' => json_encode(['deleted' => $expenseData]),
        ]);

        $expense->delete();

        // Clear cache
        $this->clearExpenseCache($user->company_id);

        return $this->successResponse(null, 'Expense deleted successfully');
    }

    /**
     * Clear cache for expenses
     */
    private function clearExpenseCache($companyId)
    {
        $keys = Cache::getStore()->tags(["expenses_company_{$companyId}"])->flush();
    }
}
