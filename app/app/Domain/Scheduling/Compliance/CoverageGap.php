<?php

namespace App\Domain\Scheduling\Compliance;

/**
 * Faixa em que faltou gente: no weekday, das start às end, faltaram missing pessoas
 * (com a competência skillId, quando não é nula).
 */
final readonly class CoverageGap
{
    public function __construct(
        public int $weekday,
        public int $start,
        public int $end,
        public ?int $skillId,
        public int $missing,
    ) {}
}
