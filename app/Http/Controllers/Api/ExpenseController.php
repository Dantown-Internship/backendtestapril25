<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Expense\IndexExpenseRequest;
use App\Http\Requests\Expense\StoreExpenseRequest;
use App\Http\Requests\Expense\UpdateExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Services\ExpenseService;
use Illuminate\Http\JsonResponse;

final class ExpenseController extends Controller
{
    public function __construct(private readonly ExpenseService $expenseService) {}

    /**
     * Display a listing of the resource.
     */
    public function index(IndexExpenseRequest $request): JsonResponse
    {
        $expenses = $this->expenseService->indexPage($request->validated());

        return $this->respondWithCollection(ExpenseResource::collection($expenses), 'Expenses retrieved successfully.');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreExpenseRequest $request): JsonResponse
    {
        $expense = $this->expenseService->create($request->validated(), $request->user());

        return $this->respondWithResource(ExpenseResource::make($expense), 'Expense created successfully.', 201);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateExpenseRequest $request, Expense $expense): JsonResponse
    {
        $expense = $this->expenseService->update($expense, $request->validated());

        return $this->respondWithResource(ExpenseResource::make($expense), 'Expense updated successfully.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function destroy(Expense $expense): JsonResponse
    {
        $this->expenseService->delete($expense);

        return $this->successResponse('Expense deleted successfully.');
    }
}
