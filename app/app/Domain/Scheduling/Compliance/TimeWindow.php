<?php

namespace App\Domain\Scheduling\Compliance;

/**
 * Janela dentro de um dia: minutos desde 00:00, fim exclusivo; weekday ISO (1 = segunda).
 */
final readonly class TimeWindow
{
    public function __construct(
        public int $weekday,
        public int $start,
        public int $end,
    ) {}

    public function overlapMinutes(int $start, int $end): int
    {
        return max(0, min($this->end, $end) - max($this->start, $start));
    }
}
