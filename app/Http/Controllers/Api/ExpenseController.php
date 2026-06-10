<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Support\ExpenseCache;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class ExpenseController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Expense::class);

        $filters = [
            'search' => (string) $request->string('search'),
            'page' => $request->integer('page', 1),
            'per_page' => max(1, min($request->integer('per_page', 15), 100)),
        ];

        $expenses = Cache::remember(
            ExpenseCache::listKey($request->user()->company_id, $filters),
            now()->addMinutes(5),
            fn () => Expense::query()
                ->with('user:id,name,email,role,company_id,created_at')
                ->when($filters['search'] !== '', function ($query) use ($filters) {
                    $query->where(fn ($q) => $q
                        ->where('title', 'like', "%{$filters['search']}%")
                        ->orWhere('category', 'like', "%{$filters['search']}%"));
                })
                ->latest()
                ->paginate($filters['per_page'])
                ->withQueryString()
        );

        return ExpenseResource::collection($expenses);
    }

    public function store(StoreExpenseRequest $request): ExpenseResource
    {
        Gate::authorize('create', Expense::class);

        $expense = $request->user()->expenses()->create([
            ...$request->validated(),
            'company_id' => $request->user()->company_id,
        ]);

        // Temporary inline invalidation — Task 7 moves this into ExpenseObserver.
        ExpenseCache::bump($expense->company_id);

        return new ExpenseResource($expense->load('user'));
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): ExpenseResource
    {
        Gate::authorize('update', $expense);

        $expense->update($request->validated());

        // Temporary inline invalidation — Task 7 moves this into ExpenseObserver.
        ExpenseCache::bump($expense->company_id);

        return new ExpenseResource($expense->load('user'));
    }

    public function destroy(Expense $expense): Response
    {
        Gate::authorize('delete', $expense);

        $expense->delete();

        // Temporary inline invalidation — Task 7 moves this into ExpenseObserver.
        ExpenseCache::bump($expense->company_id);

        return response()->noContent();
    }
}
