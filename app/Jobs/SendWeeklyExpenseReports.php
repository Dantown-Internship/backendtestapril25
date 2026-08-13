<?php

namespace App\Jobs;

use App\Enums\UserRole;
use App\Mail\WeeklyExpenseReport;
use App\Models\Company;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendWeeklyExpenseReports implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public function handle(): void
    {
        Company::query()->each(function (Company $company) {
            $company->run(function () use ($company) {
                $expenses = $company->expenses()
                    ->where('created_at', '>=', now()->subWeek())
                    ->get();

                if ($expenses->isEmpty()) {
                    return;
                }

                $total = $expenses->sum('amount');

                $company->users()
                    ->where('role', UserRole::Admin)
                    ->each(fn ($admin) => Mail::to($admin)->queue(
                        new WeeklyExpenseReport($admin, $expenses, $total)
                    ));
            });
        });
    }
}
