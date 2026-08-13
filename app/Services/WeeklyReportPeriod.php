<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class WeeklyReportPeriod
{
    /** @return array{start: CarbonImmutable, end: CarbonImmutable} */
    public function previousCompletedWeek(
        ?CarbonInterface $now = null,
        ?string $timezone = null,
    ): array {
        $timezone ??= (string) config('reports.timezone');
        $localNow = CarbonImmutable::instance($now ?? now())->setTimezone($timezone);
        $end = $localNow->startOfWeek(CarbonInterface::MONDAY);
        $start = $end->subWeek();

        return [
            'start' => $start->utc(),
            'end' => $end->utc(),
        ];
    }
}
