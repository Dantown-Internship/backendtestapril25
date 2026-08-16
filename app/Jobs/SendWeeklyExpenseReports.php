<?php

namespace App\Jobs;

use App\Mail\WeeklyExpenseReportMail;
use App\Models\Company;
use App\Models\Expense;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendWeeklyExpenseReports implements ShouldQueue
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
        $start = now()->subWeek()->startOfDay();
        $end = now();

        Company::query()
            ->with(['users' => fn ($query) => $query->where('role', 'Admin')])
            ->whereHas('users', fn ($query) => $query->where('role', 'Admin'))
            ->chunkById(100, function ($companies) use ($start, $end) {
                foreach ($companies as $company) {
                    $summary = Expense::query()
                        ->where('company_id', $company->id)
                        ->whereBetween('created_at', [$start, $end])
                        ->selectRaw('category, COUNT(*) as expense_count, SUM(amount) as total_amount')
                        ->groupBy('category')
                        ->orderBy('category')
                        ->get();

                    $total = (float) $summary->sum('total_amount');

                    foreach ($company->users as $admin) {
                        Mail::to($admin)->queue(new WeeklyExpenseReportMail(
                            company: $company,
                            summary: $summary,
                            total: $total,
                            start: $start,
                            end: $end,
                        ));
                    }
                }
            });
    }
}
