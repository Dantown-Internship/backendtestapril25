<?php

namespace App\Jobs;

use App\Enums\Role;
use App\Mail\WeeklyExpenseReportMail;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendWeeklyExpenseReportJob implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        //
    }

    public function handle(): void
    {
        $admins = User::withoutGlobalScopes()
            ->where('role', Role::Admin->value)
            ->get();

        foreach ($admins as $admin) {
            $expenses = Expense::withoutGlobalScopes()
                ->where('company_id', $admin->company_id)
                ->where('created_at', '>=', now()->subDays(7))
                ->get();

            Mail::to($admin->email)->send(new WeeklyExpenseReportMail($expenses));
        }
    }
}
