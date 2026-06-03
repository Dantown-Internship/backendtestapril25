<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\SendWeeklyExpenseReportJob;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:weekly-expense-report')]
#[Description('Send weekly expense reports to all company admins')]
final class WeeklyExpenseReport extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {

        SendWeeklyExpenseReportJob::dispatch();
        
        $this->info('Weekly expense report job queued.');

        return self::SUCCESS;
    }
}
