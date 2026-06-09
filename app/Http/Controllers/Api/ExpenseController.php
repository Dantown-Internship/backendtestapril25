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
        $user = $request->user();
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $key = sprintf(
            'company:%s:expenses:%s:%s:%s',
            $user->company_id,
            $data['search'] ?? '',
            $data['per_page'] ?? 15,
            $data['page'] ?? 1
        );

        $expenses = Cache::remember($key, now()->addMinutes(10), function () use ($user, $data) {
            return Expense::query()
                ->with('user:id,company_id,name,email,role')
                ->where('company_id', $user->company_id)
                ->when($data['search'] ?? null, function ($query, string $search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('title', 'like', "%{$search}%")
                            ->orWhere('category', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->paginate($data['per_page'] ?? 15);
        });

        return response()->json($expenses);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'category' => ['required', 'string', 'max:255'],
        ]);

        $expense = Expense::create([
            'company_id' => $user->company_id,
            'user_id' => $user->id,
            'title' => $data['title'],
            'amount' => $data['amount'],
            'category' => $data['category'],
        ]);

        $this->clearExpenseCache($user->company_id);

        return response()->json($expense->load('user:id,company_id,name,email,role'), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $expense = Expense::where('company_id', $user->company_id)->findOrFail($id);
        $old = $expense->only(['title', 'amount', 'category', 'user_id', 'company_id']);
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'amount' => ['sometimes', 'numeric', 'min:0.01'],
            'category' => ['sometimes', 'string', 'max:255'],
        ]);

        $expense->update($data);

        AuditLog::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'action' => 'expense.updated',
            'changes' => [
                'old' => $old,
                'new' => $expense->fresh()->only(['title', 'amount', 'category', 'user_id', 'company_id']),
            ],
            'created_at' => now(),
        ]);

        $this->clearExpenseCache($user->company_id);

        return response()->json($expense->load('user:id,company_id,name,email,role'));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $expense = Expense::where('company_id', $user->company_id)->findOrFail($id);
        $old = $expense->only(['title', 'amount', 'category', 'user_id', 'company_id']);

        $expense->delete();

        AuditLog::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'action' => 'expense.deleted',
            'changes' => [
                'old' => $old,
                'new' => null,
            ],
            'created_at' => now(),
        ]);

        $this->clearExpenseCache($user->company_id);

        return response()->json(null, 204);
    }

    private function clearExpenseCache(int $companyId): void
    {
        Cache::flush();
    }
}
