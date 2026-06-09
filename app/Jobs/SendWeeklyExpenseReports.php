<?php

namespace App\Jobs;

use App\Mail\WeeklyExpenseReportMail;
use App\Models\Company;
use App\Models\Expense;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendWeeklyExpenseReports implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        Company::query()
            ->with(['users' => fn ($query) => $query->where('role', 'Admin')])
            ->chunkById(100, function ($companies) {
                foreach ($companies as $company) {
                    $query = Expense::where('company_id', $company->id)
                        ->where('created_at', '>=', now()->subWeek());

                    $count = (clone $query)->count();
                    $total = (string) (clone $query)->sum('amount');

                    foreach ($company->users as $admin) {
                        Mail::to($admin->email)->queue(new WeeklyExpenseReportMail($company, $total, $count));
                    }
                }
            });
    }
}
