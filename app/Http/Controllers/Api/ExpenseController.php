<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Expense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ExpenseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        $version = $this->cacheVersion($user->company_id);
        $cacheKey = 'expenses:'.$user->company_id.':'.$version.':'.md5(json_encode([
            'search' => $validated['search'] ?? null,
            'per_page' => $validated['per_page'] ?? 15,
            'page' => $validated['page'] ?? 1,
        ]));

        $expenses = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($request, $user) {
            return Expense::query()
                ->with(['user:id,name,email,company_id'])
                ->where('company_id', $user->company_id)
                ->when($request->filled('search'), function ($query) use ($request) {
                    $search = $request->string('search')->toString();

                    $query->where(function ($query) use ($search) {
                        $query->where('title', 'like', "%{$search}%")
                            ->orWhere('category', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->paginate($request->integer('per_page', 15));
        });

        return response()->json($expenses);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'category' => ['required', 'string', 'max:255'],
        ]);

        $expense = Expense::create([
            ...$validated,
            'company_id' => $request->user()->company_id,
            'user_id' => $request->user()->id,
        ]);

        $this->bumpCacheVersion($request->user()->company_id);

        return response()->json([
            'message' => 'Expense created successfully.',
            'expense' => $expense->load('user:id,name,email,company_id'),
        ], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $expense = $this->tenantExpense($request, $id);
        $this->authorize('update', $expense);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'amount' => ['sometimes', 'required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'category' => ['sometimes', 'required', 'string', 'max:255'],
        ]);

        $old = $expense->only(['title', 'amount', 'category']);
        $expense->update($validated);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'company_id' => $request->user()->company_id,
            'action' => 'expense.updated',
            'changes' => [
                'expense_id' => $expense->id,
                'old' => $old,
                'new' => $expense->fresh()->only(['title', 'amount', 'category']),
            ],
        ]);

        $this->bumpCacheVersion($request->user()->company_id);

        return response()->json([
            'message' => 'Expense updated successfully.',
            'expense' => $expense->load('user:id,name,email,company_id'),
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $expense = $this->tenantExpense($request, $id);
        $this->authorize('delete', $expense);

        $old = $expense->only(['title', 'amount', 'category']);
        $expenseId = $expense->id;

        $expense->delete();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'company_id' => $request->user()->company_id,
            'action' => 'expense.deleted',
            'changes' => [
                'expense_id' => $expenseId,
                'old' => $old,
                'new' => null,
            ],
        ]);

        $this->bumpCacheVersion($request->user()->company_id);

        return response()->json([
            'message' => 'Expense deleted successfully.',
        ]);
    }

    private function tenantExpense(Request $request, string $id): Expense
    {
        return Expense::query()
            ->where('company_id', $request->user()->company_id)
            ->findOrFail($id);
    }

    private function cacheVersion(int $companyId): int
    {
        return (int) Cache::rememberForever("expenses:company:{$companyId}:version", fn () => 1);
    }

    private function bumpCacheVersion(int $companyId): void
    {
        $key = "expenses:company:{$companyId}:version";

        Cache::put($key, $this->cacheVersion($companyId) + 1);
    }
}
