<?php

use App\Jobs\WeeklyExpenseReportJob;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new WeeklyExpenseReportJob)->weekly()->mondays()->at('08:00');
