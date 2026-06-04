<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Services\ExpenseService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ExpenseController extends Controller
{
    use ApiResponseTrait;

    public function __construct(protected ExpenseService $expenseService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $expenses = $this->expenseService->getExpenses(
            $request->user()->company_id,
            $request->get('search', ''),
            (int) $request->get('page', 1)
        );

        return ExpenseResource::collection($expenses);
    }

    public function store(StoreExpenseRequest $request)
    {
        $expense = $this->expenseService->createExpense(
            $request->validated(),
            $request->user()->company_id,
            $request->user()->id
        );

        return (new ExpenseResource($expense))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): ExpenseResource
    {
        $updated = $this->expenseService->updateExpense(
            $expense,
            $request->validated(),
            $request->user()->company_id
        );

        return new ExpenseResource($updated);
    }

    public function destroy(Request $request, Expense $expense)
    {
        $this->expenseService->deleteExpense($expense, $request->user()->company_id);

        return response()->noContent();
    }
}
