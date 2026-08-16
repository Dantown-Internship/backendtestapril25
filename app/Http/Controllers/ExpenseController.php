<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Services\AuditService;
use App\Traits\HttpResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ExpenseController extends Controller
{
    use HttpResponse;

    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Expense::with(['user:id,name,email', 'company:id,name'])
            ->where('company_id', $request->user()->company_id);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        $perPage = min($request->input('per_page', 15), 100);
        $expenses = $query->latest()->paginate($perPage);

        return $this->success($expenses);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'category' => ['required', 'string', 'max:255'],
        ]);

        $expense = Expense::create([
            'company_id' => $request->user()->company_id,
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'amount' => $validated['amount'],
            'category' => $validated['category'],
        ]);

        $expense->load(['user:id,name,email', 'company:id,name']);

        Cache::forget("company_{$request->user()->company_id}_expenses");

        return $this->createdResponse($expense, 'Expense created successfully');
    }

    public function show(Request $request, Expense $expense): JsonResponse
    {
        if ($expense->company_id !== $request->user()->company_id) {
            return $this->error('Expense not found', 404);
        }

        $expense->load(['user:id,name,email', 'company:id,name']);

        return $this->success($expense);
    }

    public function update(Request $request, Expense $expense): JsonResponse
    {
        if ($expense->company_id !== $request->user()->company_id) {
            return $this->error('Expense not found', 404);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'amount' => ['sometimes', 'required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'category' => ['sometimes', 'required', 'string', 'max:255'],
        ]);

        $oldValues = $expense->only(['title', 'amount', 'category']);

        $expense->update($validated);

        $newValues = $expense->only(['title', 'amount', 'category']);

        $this->auditService->logExpenseUpdated($expense, $oldValues, $newValues);

        Cache::forget("company_{$request->user()->company_id}_expenses");

        $expense->load(['user:id,name,email', 'company:id,name']);

        return $this->success($expense, 'Expense updated successfully');
    }

    public function destroy(Request $request, Expense $expense): JsonResponse
    {
        if ($expense->company_id !== $request->user()->company_id) {
            return $this->error('Expense not found', 404);
        }

        $this->auditService->logExpenseDeleted($expense);

        $expense->delete();

        Cache::forget("company_{$request->user()->company_id}_expenses");

        return $this->success([], 'Expense deleted successfully');
    }
}
