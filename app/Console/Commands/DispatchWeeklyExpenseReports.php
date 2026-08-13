<?php

namespace App\Console\Commands;

use App\Jobs\SendWeeklyExpenseReport;
use App\Models\Company;
use App\Services\WeeklyReportPeriod;
use Illuminate\Console\Command;

class DispatchWeeklyExpenseReports extends Command
{
    protected $signature = 'reports:dispatch-weekly';

    protected $description = 'Queue the previous completed weekly expense report for every company';

    public function handle(WeeklyReportPeriod $period): int
    {
        $range = $period->previousCompletedWeek();
        $dispatched = 0;

        Company::query()
            ->select('id')
            ->orderBy('id')
            ->lazyById()
            ->each(function (Company $company) use ($range, &$dispatched): void {
                SendWeeklyExpenseReport::dispatch(
                    $company->id,
                    $range['start'],
                    $range['end'],
                );
                $dispatched++;
            });

        $this->info("Queued {$dispatched} weekly expense report(s).");

        return self::SUCCESS;
    }
}
