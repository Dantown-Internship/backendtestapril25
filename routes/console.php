<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('reports:dispatch-weekly')
    ->weeklyOn((int) config('reports.day'), (string) config('reports.time'))
    ->timezone((string) config('reports.timezone'))
    ->withoutOverlapping()
    ->onOneServer();
