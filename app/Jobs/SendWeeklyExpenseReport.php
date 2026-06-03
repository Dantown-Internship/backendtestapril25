<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

use App\Models\Company;
use App\Mail\WeeklyExpenseReport;
use App\Models\Expense;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendWeeklyExpenseReport implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $start_date = now()->subWeek();
        $end_date = now();

        Company::with(['admins'])
        ->with(['expenses' => function ($query) use ($start_date, $end_date) {
            $query->select(['id', 'company_id', 'title', 'amount', 'category', 'user_id', 'created_at'])
                ->whereBetween('created_at', [$start_date, $end_date])
                ->with('user:id,name') 
                ->latest();
        }])
        ->chunkById(100, function ($companies) {
            foreach ($companies as $company) {
                $admins = $company->admins;
                $expenses = $company->expenses; 

                if ($admins->isEmpty() || $expenses->isEmpty()) {
                    continue;
                }

                // Calculate the total aggregated spend
                $totalAmount = $expenses->sum('amount');

                foreach ($admins as $admin) {
                    Mail::to($admin->email)->send(new WeeklyExpenseReport(
                        company: $company,
                        admin: $admin,
                        expenses: $expenses,
                        totalAmount: $totalAmount
                    ));
                }
            }
        });
    }
}
