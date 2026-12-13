<?php

namespace App\Domain\Scheduling;

use Carbon\CarbonImmutable;

final class ScheduleWeek
{
    public static function monday(?string $date): CarbonImmutable
    {
        if ($date !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            [$year, $month, $day] = array_map('intval', explode('-', $date));

            if (checkdate($month, $day, $year)) {
                return CarbonImmutable::create($year, $month, $day)->startOfWeek(CarbonImmutable::MONDAY);
            }
        }

        return self::next();
    }

    public static function next(): CarbonImmutable
    {
        return CarbonImmutable::today()->startOfWeek(CarbonImmutable::MONDAY)->addWeek();
    }
}
