<?php

namespace App\Domain\Scheduling\Actions;

use App\Domain\Scheduling\Models\Schedule;
use App\Domain\Scheduling\Models\Shift;

final class UnpinShifts
{
    public function handle(Schedule $schedule): int
    {
        return Shift::query()->where('schedule_id', $schedule->id)->where('pinned', true)->update(['pinned' => false]);
    }
}
