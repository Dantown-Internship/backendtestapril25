<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Http\Requests\ExpenseRequest;
use App\Http\Resources\ExpenseResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $company = $request->company;
        $page = $request->page ?? 1;
        $search_title = strtolower(trim($request->get('title', '')));
        $search_category = strtolower(trim($request->get('category', '')));

        $cache_key = 'expenses:' . md5(implode(':', [
            $company->id,
            $page,
            $search_title,
            $search_category,
        ]));

        $expenses = Cache::tags(['expenses', "company_{$company->id}"])->remember($cache_key, 3600, function () use ($company, $search_title, $search_category) {
            $query = $company->expenses()
                ->select([
                    'id',
                    'title',
                    'amount',
                    'category',
                    'user_id',
                    'created_at',
                ])
                ->with(['user:id,name']);

            if ($search_title) {
                $query->where('title', 'like', "%{$search_title}%");
            }

            if ($search_category) {
                $query->where('category', 'like', "%{$search_category}%");
            }

            $expenses = $query->latest()->paginate(10);

            return ExpenseResource::collection($expenses)->additional([
                'status' => true,
                'message' => 'Expenses retrieved successfully',
            ])->response()->getData(true);
        });

        return response()->json($expenses);

    }

    public function store(ExpenseRequest $request)
    {
        $user = $request->user();

        $data = $request->validated();
        $data['company_id'] = $user->company_id;

        $user->expenses()->create($data);

        return response()->json([
            'status' => true,
            'message' => 'Expense created successfully'
        ], 201);
    }

    public function update(ExpenseRequest $request, $id)
    {
        $data = $request->validated();
        $company = $request->company;

        $expense = $company->expenses()->findOrFail($id);
        $expense->update($data);

        return response()->json([
            'status' => true,
            'message' => 'Expense updated successfully'
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $company = $request->company;

        $expense = $company->expenses()->findOrFail($id);
        $expense->delete();

        return response()->json([
            'status' => true,
            'message' => 'Expense deleted successfully'
        ]);
    }
}
