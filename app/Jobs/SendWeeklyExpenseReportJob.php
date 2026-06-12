<?php

namespace App\Jobs;

use App\Enums\UserRoleEnum;
use App\Mail\WeeklyExpenseReportMail;
use App\Models\Company;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendWeeklyExpenseReportJob implements ShouldQueue
{
    // use Dispatchable;
    use Queueable;

    public function handle(): void
    {
        Company::query()
            ->with('users')
            ->chunkById(
                100,
                function ($companies) {

                    foreach ($companies as $company) {

                        $admins = $company->users
                            ->where('role',UserRoleEnum::ADMIN);

                        foreach ($admins as $admin) {
                            Mail::to($admin)->queue(new WeeklyExpenseReportMail($company));
                        }
                    }
                }
            );
    }
}