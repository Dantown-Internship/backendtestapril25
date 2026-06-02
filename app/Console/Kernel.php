<?php

namespace App\Console;

use App\Jobs\SendWeeklyExpenseReport;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Run weekly expense report job every Monday at 9 AM
        $schedule->job(new SendWeeklyExpenseReport())
            ->weeklyOn(1, '09:00'); // 1 = Monday
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
