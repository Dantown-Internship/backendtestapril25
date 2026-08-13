<?php

namespace App\Http\Controllers\Api;

use App\Actions\Expenses\DeleteExpense;
use App\Actions\Expenses\UpdateExpense;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListExpenseRequest;
use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class ExpenseController extends Controller
{
    public function index(ListExpenseRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();
        $search = trim($validated['search'] ?? '');

        $expenses = $request->user()
            ->company
            ->expenses()
            ->with('user:id,name,email')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = '%'.$this->escapeLike($search).'%';

                $query->where(function (Builder $query) use ($pattern): void {
                    $query
                        ->whereRaw("LOWER(title) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                        ->orWhereRaw("LOWER(category) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return ExpenseResource::collection($expenses);
    }

    public function store(StoreExpenseRequest $request): JsonResponse
    {
        $actor = $request->user();
        $expense = Expense::query()->create([
            ...$request->safe()->except(['company_id', 'user_id']),
            'company_id' => $actor->company_id,
            'user_id' => $actor->id,
        ]);

        return (new ExpenseResource($expense->load('user:id,name,email')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(
        UpdateExpenseRequest $request,
        Expense $tenantExpense,
        UpdateExpense $updateExpense,
    ): ExpenseResource {
        return new ExpenseResource($updateExpense->handle(
            $request->user(),
            $tenantExpense,
            $request->safe()->except(['company_id', 'user_id']),
        ));
    }

    public function destroy(
        Expense $tenantExpense,
        DeleteExpense $deleteExpense,
    ): Response {
        $this->authorize('delete', $tenantExpense);
        $deleteExpense->handle(request()->user(), $tenantExpense);

        return response()->noContent();
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
