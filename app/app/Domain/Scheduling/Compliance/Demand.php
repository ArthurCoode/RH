<?php

namespace App\Domain\Scheduling\Compliance;

/**
 * Faixa de cobertura: no weekday, das start às end, pelo menos minPeople pessoas
 * (com a competência skillId, quando não é nula).
 */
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
