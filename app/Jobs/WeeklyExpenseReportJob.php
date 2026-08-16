<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\Expense;
use App\RolesEnum;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class WeeklyExpenseReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public function handle(): void
    {
        $companies = Company::with(['users' => function ($query) {
            $query->whereHas('roles', fn ($q) => $q->where('name', RolesEnum::Admin->value));
        }])->get();

        foreach ($companies as $company) {
            $expenses = Expense::where('company_id', $company->id)
                ->where('created_at', '>=', now()->subWeek())
                ->get();

            $totalAmount = $expenses->sum('amount');
            $categoryBreakdown = $expenses->groupBy('category')
                ->map(fn ($cat) => $cat->count());

            $report = [
                'company' => $company->name,
                'period' => now()->subWeek()->format('Y-m-d').' to '.now()->format('Y-m-d'),
                'total_expenses' => $expenses->count(),
                'total_amount' => number_format($totalAmount, 2),
                'category_breakdown' => $categoryBreakdown,
            ];

            foreach ($company->users as $admin) {
                Log::info("Weekly Expense Report for {$admin->email}", $report);
            }
        }

        Log::info('Weekly expense report job completed at '.now()->toDateTimeString());
    }
}
