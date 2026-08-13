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
use App\Services\ExpenseListCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ExpenseController extends Controller
{
    public function index(ListExpenseRequest $request, ExpenseListCache $cache): JsonResponse
    {
        $validated = $request->validated();
        $search = trim($validated['search'] ?? '');
        $page = (int) ($validated['page'] ?? 1);
        $perPage = (int) ($validated['per_page'] ?? 15);
        $companyId = $request->user()->company_id;

        $response = $cache->remember(
            $companyId,
            $search,
            $page,
            $perPage,
            function () use ($companyId, $search, $page, $perPage): array {
                $expenses = Expense::query()
                    ->where('company_id', $companyId)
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
                    ->paginate($perPage, ['*'], 'page', $page)
                    ->withQueryString();

                return ExpenseResource::collection($expenses)->response()->getData(true);
            },
        );

        return response()->json($response);
    }

    public function store(StoreExpenseRequest $request, ExpenseListCache $cache): JsonResponse
    {
        $actor = $request->user();
        $expense = DB::transaction(function () use ($actor, $cache, $request): Expense {
            $expense = Expense::query()->create([
                ...$request->safe()->except(['company_id', 'user_id']),
                'company_id' => $actor->company_id,
                'user_id' => $actor->id,
            ]);

            DB::afterCommit(fn () => $cache->invalidateCompany($actor->company_id));

            return $expense;
        });

        return (new ExpenseResource($expense->load('user:id,name,email')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(
        UpdateExpenseRequest $request,
        Expense $tenantExpense,
        UpdateExpense $updateExpense,
    ): ExpenseResource {
        $expense = $updateExpense->handle(
            $request->user(),
            $tenantExpense,
            $request->safe()->except(['company_id', 'user_id']),
        );

        return new ExpenseResource($expense);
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
