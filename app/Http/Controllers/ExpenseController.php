<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $companyId = $request->user()->company_id;
        $search = $request->get('search', '');
        $page = $request->get('page', 1);
        
        $cacheKey = "expenses_{$companyId}_page_{$page}_search_{$search}";
        
        // Use tags if supported (e.g. Redis), fallback to simple remember if not configured
        if (Cache::supportsTags()) {
            $expenses = Cache::tags(["company_{$companyId}_expenses"])->remember($cacheKey, 600, function() use ($search) {
                return $this->getExpensesQuery($search);
            });
        } else {
            $expenses = Cache::remember($cacheKey, 60, function() use ($search) {
                return $this->getExpensesQuery($search);
            });
        }

        return response()->json($expenses);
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

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric',
            'category' => 'required|string|max:255',
        ]);

        $expense = Expense::create([
            'company_id' => $request->user()->company_id,
            'user_id' => $request->user()->id,
            'title' => $request->title,
            'amount' => $request->amount,
            'category' => $request->category,
        ]);

        $this->clearCache($request->user()->company_id);

        return response()->json($expense, 201);
    }

    public function update(Request $request, Expense $expense)
    {
        $request->validate([
            'title' => 'string|max:255',
            'amount' => 'numeric',
            'category' => 'string|max:255',
        ]);

        $expense->update($request->only(['title', 'amount', 'category']));

        $this->clearCache($request->user()->company_id);

        return response()->json($expense);
    }

    public function destroy(Request $request, Expense $expense)
    {
        $expense->delete();
        
        $this->clearCache($request->user()->company_id);

        return response()->json(null, 204);
    }

    private function clearCache($companyId)
    {
        if (Cache::supportsTags()) {
            Cache::tags(["company_{$companyId}_expenses"])->flush();
        }
    }
}
