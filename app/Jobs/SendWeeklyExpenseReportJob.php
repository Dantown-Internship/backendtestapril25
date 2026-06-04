<?php

namespace App\Jobs;

use App\Mail\WeeklyExpenseReportMail;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendWeeklyExpenseReportJob implements ShouldQueue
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
        $admins = User::withoutGlobalScopes()->where('role', 'Admin')->get();

        foreach ($admins as $admin) {
            $companyId = $admin->company_id;
            
            $expenses = Expense::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('created_at', '>=', now()->subDays(7))
                ->get();
                
            Mail::to($admin->email)->send(new WeeklyExpenseReportMail($expenses));
        }
    }
}
