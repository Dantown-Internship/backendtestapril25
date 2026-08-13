<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

class ExpenseController extends Controller
{
    /**
     * List the authenticated user's company expenses, paginated, searchable
     * by title/category, served from the Redis-backed cache.
     */
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $companyId = $request->user()->company_id;
        $page = max(1, (int) $request->query('page', 1));

        // Versioned cache key: the observer bumps the version on every
        // write, so stale pages die naturally — no cache tags needed
        // (tags are unsupported on the file/array stores tests use).
        $version = (int) Cache::get("expenses:version:{$companyId}", 0);
        $key = "expenses:list:{$companyId}:{$version}:".md5($search).":{$page}";

        try {
            $paginator = Cache::rememberForever(
                $key,
                fn () => $this->expenseQuery($search)->paginate(15)
            );
        } catch (Throwable) {
            // A cache outage must never break the API.
            $paginator = $this->expenseQuery($search)->paginate(15);
        }

        return ApiResponse::success(
            ExpenseResource::collection($paginator),
            'Expenses retrieved.'
        );
    }

    /**
     * Create an expense pinned to the authenticated user and their company.
     */
    public function store(StoreExpenseRequest $request): JsonResponse
    {
        $expense = $request->user()->expenses()->create(
            $request->validated() + ['company_id' => $request->user()->company_id]
        );

        return ApiResponse::success(
            new ExpenseResource($expense->load('user:id,name,email,role,company_id')),
            'Expense created.',
            201
        );
    }

    /**
     * Update an expense (Managers & Admins). The tenant scope resolves the
     * route binding, so other companies' expenses are a 404 by design.
     */
    public function update(UpdateExpenseRequest $request, Expense $expense): JsonResponse
    {
        $expense->update($request->validated());

        return ApiResponse::success(
            new ExpenseResource($expense->fresh()->load('user:id,name,email,role,company_id')),
            'Expense updated.'
        );
    }

    /**
     * Soft-delete an expense (Managers & Admins).
     *
     * Admins may delete any expense in the company; Managers may only
     * delete their own. The audit observer records the old values; the
     * cache version bump invalidates list caches.
     */
    public function destroy(Request $request, Expense $expense): JsonResponse
    {
        abort_unless(
            $request->user()->role === Role::Admin || $expense->user_id === $request->user()->id,
            403,
            'You can only delete your own expenses.'
        );

        $expense->delete();

        return ApiResponse::success(message: 'Expense deleted.');
    }

    /**
     * Restore a soft-deleted expense (Admins only).
     *
     * Uses a raw id parameter on purpose — route-model binding would never
     * resolve a soft-deleted row. The tenant scope still applies via
     * onlyTrashed(), so foreign ids stay 404.
     */
    public function restore(Request $request, string $id): JsonResponse
    {
        $expense = Expense::onlyTrashed()->findOrFail($id);

        $expense->restore();

        return ApiResponse::success(
            new ExpenseResource($expense->fresh()->load('user:id,name,email,role,company_id')),
            'Expense restored.'
        );
    }

    /**
     * The shared list query: eager-loaded user, optional search on
     * title/category, newest first.
     */
    private function expenseQuery(string $search): Builder
    {
        return Expense::query()
            ->with('user:id,name,email,role,company_id')
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
            ))
            ->latest();
    }
}
