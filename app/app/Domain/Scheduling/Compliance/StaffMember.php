<?php

namespace App\Domain\Scheduling\Compliance;

final readonly class StaffMember
{
    /**
     * @param  list<int>  $skillIds
     * @param  list<TimeWindow>  $unavailable
     * @param  list<TimeWindow>  $preferred
     */
    public function __construct(
        public int $id,
        public int $contractWeeklyMinutes,
        public array $skillIds = [],
        public array $unavailable = [],
        public array $preferred = [],
        public ?int $previousSundayEnd = null,
    ) {}

    public function hasSkill(?int $skillId): bool
    {
        return $skillId === null || in_array($skillId, $this->skillIds, true);
    }

    public function baseWeeklyMinutes(WeekRules $rules): int
    {
        return min($this->contractWeeklyMinutes, $rules->weeklyMaxMinutes);
    }

    public function unavailableMinutes(PlannedShift $shift): int
    {
        $minutes = 0;

        foreach ($this->unavailable as $window) {
            if ($window->weekday === $shift->weekday) {
                $minutes += $window->overlapMinutes($shift->start, $shift->end);
            }
        }

        return $minutes;
    }

    public function firstUnavailableWindow(PlannedShift $shift): ?TimeWindow
    {
        foreach ($this->unavailable as $window) {
            if ($window->weekday === $shift->weekday && $window->overlapMinutes($shift->start, $shift->end) > 0) {
                return $window;
            }
        }

        return null;
    }

    public function minutesOutsidePreferred(PlannedShift $shift): int
    {
        $sameDay = array_filter($this->preferred, fn (TimeWindow $window) => $window->weekday === $shift->weekday);

        if ($sameDay === []) {
            return 0;
        }

        $inside = array_sum(array_map(fn (TimeWindow $window) => $window->overlapMinutes($shift->start, $shift->end), $sameDay));

        return max(0, $shift->spanMinutes() - $inside);
    }
}
