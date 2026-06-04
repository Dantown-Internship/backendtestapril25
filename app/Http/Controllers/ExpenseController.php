<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Services\ExpenseService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    use ApiResponseTrait;

    protected $expenseService;

    public function __construct(ExpenseService $expenseService)
    {
        $this->expenseService = $expenseService;
    }

    public function index(Request $request)
    {
        $expenses = $this->expenseService->getExpenses(
            $request->user()->company_id,
            $request->get('search', ''),
            $request->get('page', 1)
        );

        return $this->successResponse($expenses);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric',
            'category' => 'required|string|max:255',
        ]);

        $expense = $this->expenseService->createExpense(
            $data, 
            $request->user()->company_id, 
            $request->user()->id
        );

        return $this->successResponse($expense, 201);
    }

    public function update(Request $request, Expense $expense)
    {
        $data = $request->validate([
            'title' => 'string|max:255',
            'amount' => 'numeric',
            'category' => 'string|max:255',
        ]);

        $updatedExpense = $this->expenseService->updateExpense(
            $expense, 
            $data, 
            $request->user()->company_id
        );

        return $this->successResponse($updatedExpense);
    }

    public function destroy(Request $request, Expense $expense)
    {
        $this->expenseService->deleteExpense($expense, $request->user()->company_id);

        return response()->json(null, 204);
    }
}
