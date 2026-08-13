<?php

namespace App\Jobs;

use App\Enums\Role;
use App\Mail\WeeklyExpenseReport;
use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendWeeklyExpenseReport implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public Company $company)
    {
        //
    }

    /**
     * Execute the job: summarise the company's last-week expenses by
     * category, then email the report to every Admin of that company.
     */
    public function handle(): void
    {
        // forCompany() bypasses the tenant global scope — required here,
        // since queue workers run without an authenticated user.
        $summary = Expense::forCompany($this->company->id)
            ->where('created_at', '>=', now()->subWeek())
            ->selectRaw('category, count(*) as total_count, sum(amount) as total_amount')
            ->groupBy('category')
            ->orderByDesc('total_amount')
            ->get();

        $this->company->users()
            ->where('role', Role::Admin->value)
            ->get()
            ->each(function (User $admin) use ($summary): void {
                Mail::to($admin)->send(new WeeklyExpenseReport($this->company, $summary));
            });
    }
}
