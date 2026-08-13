<?php

use App\Jobs\SendWeeklyExpenseReport;
use App\Models\Company;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Dispatch one queued weekly expense report per company every Monday at 08:00.
Schedule::call(function () {
    Company::query()->get()->each(
        fn (Company $company) => SendWeeklyExpenseReport::dispatch($company)
    );
})->weeklyOn(1, '08:00')->name('weekly-expense-report');
