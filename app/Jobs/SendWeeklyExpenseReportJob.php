<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\RoleEnum;
use App\Mail\WeeklyExpenseReportMail;
use App\Models\Company;
use App\Models\User;
use App\Services\ExpenseReportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

final class SendWeeklyExpenseReportJob implements ShouldQueue
{
    use Queueable;

    /**
     * Send weekly expense report to all admins
     */
    public function handle(ExpenseReportService $reportService): void
    {

        Company::query()->each(function (Company $company) use ($reportService): void {
            $report = $reportService->forCompany($company, now()->subWeek(), now());

            $admins = User::query()->where('company_id', $company->id)->where('role', RoleEnum::Admin)->get();

            $admins->each(function (User $admin) use ($company, $report): void {
                Mail::to($admin->email)->send(new WeeklyExpenseReportMail($company, $admin, $report));
            });
        });
    }
}
