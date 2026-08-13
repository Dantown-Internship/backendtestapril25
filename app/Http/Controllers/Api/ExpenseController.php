<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->value();
        $page = $request->integer('page', 1);

        // Cache::* is tenant-aware (CacheTenancyBootstrapper tags every call
        // with the current company), so this key only ever needs to be
        // unique per query shape, not per company.
        $cacheKey = "expenses:page={$page}:search={$search}";

        $expenses = Cache::remember($cacheKey, now()->addMinute(), function () use ($search) {
            return Expense::query()
                ->with('user:id,name')
                ->when($search, function ($query, $search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('title', 'like', "%{$search}%")
                            ->orWhere('category', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->paginate(15);
        });

        return ExpenseResource::collection($expenses);
    }

    public function store(StoreExpenseRequest $request)
    {
        $expense = $request->user()->expenses()->create($request->validated());

        Cache::flush();

        return ExpenseResource::make($expense->load('user:id,name'))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateExpenseRequest $request, Expense $expense)
    {
        $this->authorize('update', $expense);

        $expense->update($request->validated());

        Cache::flush();

        return ExpenseResource::make($expense->load('user:id,name'));
    }

    public function destroy(Expense $expense)
    {
        $this->authorize('delete', $expense);

        $expense->delete();

        Cache::flush();

        return response()->noContent();
    }
}
