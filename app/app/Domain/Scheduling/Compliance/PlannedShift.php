<?php

namespace App\Domain\Scheduling\Compliance;

final readonly class PlannedShift
{
    public function __construct(
        public int $employeeId,
        public int $weekday,
        public int $start,
        public int $end,
        public int $breakMinutes,
    ) {}

    public function spanMinutes(): int
    {
        return $this->end - $this->start;
    }

    public function workMinutes(): int
    {
        return $this->end - $this->start - $this->breakMinutes;
    }

    public function covers(int $from, int $to): bool
    {
        return $this->start <= $from && $this->end >= $to;
    }
}
