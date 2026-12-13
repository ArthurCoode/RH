<?php

namespace App\Domain\Scheduling\Compliance;

final readonly class Demand
{
    public function __construct(
        public int $weekday,
        public int $start,
        public int $end,
        public ?int $skillId,
        public int $minPeople,
    ) {}
}
