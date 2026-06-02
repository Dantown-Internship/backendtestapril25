<?php

namespace App\Jobs;

use App\Mail\WeeklyExpenseReport;
use App\Models\Company;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendWeeklyExpenseReport implements ShouldQueue
{
    use Queueable;

    protected $companyId;

    /**
     * Create a new job instance.
     */
    public function __construct($companyId = null)
    {
        $this->companyId = $companyId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $companies = $this->companyId 
            ? Company::where('id', $this->companyId)->get()
            : Company::all();

        foreach ($companies as $company) {
            // Get all admins for the company
            $admins = User::where('company_id', $company->id)
                ->where('role', 'Admin')
                ->get();

            // Get this week's expenses
            $expenses = $company->expenses()
                ->where('created_at', '>=', now()->startOfWeek())
                ->where('created_at', '<=', now()->endOfWeek())
                ->with('user:id,name,email')
                ->get();

            // Send email to each admin
            foreach ($admins as $admin) {
                Mail::to($admin->email)->send(
                    new WeeklyExpenseReport($company, $expenses, $admin)
                );
            }
        }
    }
}
