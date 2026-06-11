<?php

namespace App\Http\Controllers\Api;

use App\DataTables\ExpenseDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Support\ExpenseCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ExpenseController extends Controller
{
    public function index(Request $request, ExpenseDataTable $dataTable): JsonResponse
    {
        Gate::authorize('viewAny', Expense::class);

        $filters = [
            'filter' => (array) $request->input('filter', []),
            'page' => $request->integer('page', 1),
            'perPage' => max(1, min($request->integer('perPage', 15), 100)),
            'sort' => (string) $request->input('sort', ''),
        ];

        $expenses = Cache::remember(
            ExpenseCache::listKey($request->user()->company_id, $filters),
            now()->addMinutes(5),
            fn () => $dataTable->paginate($request)
        );

        // Clone before transforming: the cached paginator must keep its
        // untransformed Expense models (the array store holds the same
        // instance; serialized stores rely on the model allowlist).
        // resolve() maps the page items through ExpenseResource (uuid-only)
        // before formatPaginateResponseData() reads them — raw models would
        // leak id and company_id.
        return $this->sendSuccessResponse('Expenses retrieved', $this->formatPaginateResponseData(
            'expenses',
            (clone $expenses)->setCollection(collect(ExpenseResource::collection($expenses->getCollection())->resolve()))
        ));
    }

    public function store(StoreExpenseRequest $request): JsonResponse
    {
        Gate::authorize('create', Expense::class);

        $expense = $request->user()->expenses()->create([
            ...$request->validated(),
            'company_id' => $request->user()->company_id,
        ]);

        return $this->sendSuccessResponse('Expense created', [
            'expense' => new ExpenseResource($expense->load('user')),
        ], 201);
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): JsonResponse
    {
        Gate::authorize('update', $expense);

        // Atomic with the observer's audit-log insert: a failed audit write rolls back the update.
        DB::transaction(fn () => $expense->update($request->validated()));

        return $this->sendSuccessResponse('Expense updated', [
            'expense' => new ExpenseResource($expense->load('user')),
        ]);
    }

    public function destroy(Expense $expense): Response
    {
        Gate::authorize('delete', $expense);

        // Atomic with the observer's audit-log insert: a failed audit write rolls back the delete.
        DB::transaction(fn () => $expense->delete());

        return response()->noContent();
    }
}
