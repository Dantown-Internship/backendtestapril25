<?php

namespace App\Http\Controllers;

use App\Http\Requests\Expense\StoreExpenseRequest;
use App\Http\Requests\Expense\UpdateExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Services\ExpenseService;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function __construct(private readonly ExpenseService $expenseService) {}

    public function index(Request $request)
    {
        return ExpenseResource::collection($this->expenseService->list($request->all()));
    }

    public function store(StoreExpenseRequest $request) {

        return response()->json([
            'data' => $this->expenseService
                ->create(
                    $request->validated()
                ),
        ]);
    }

    public function update(UpdateExpenseRequest $request,Expense $expense) 
    {
        return response()->json([
            'data' => $this->expenseService
                ->update(
                    $expense,
                    $request->validated()
                ),
        ]);
    }

    public function destroy(Expense $expense) 
    {
        $this->expenseService->delete($expense);

        return response()->json([
            'message' => 'Expense deleted successfully',
        ]);
    }
}