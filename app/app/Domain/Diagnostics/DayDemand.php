<?php

namespace App\Domain\Diagnostics;

use App\Support\IntMath;

/**
 * Demanda consolidada de um dia da semana.
 */
final readonly class DayDemand
{
    public function __construct(
        public Weekday $weekday,
        public int $personMinutes,
        public int $peakPeople,
        public int $storeMinutes,
    ) {}

    /**
     * @param  list<CoverageBand>  $bands
     * @return array<int, self> indexado pelo valor do Weekday, só dias com faixas
     */
    public static function fromBands(array $bands): array
    {
        $days = [];

        foreach (Weekday::cases() as $weekday) {
            $ofDay = array_values(array_filter($bands, fn (CoverageBand $band) => $band->weekday === $weekday));

            if ($ofDay === []) {
                continue;
            }

            $days[$weekday->value] = new self(
                weekday: $weekday,
                personMinutes: array_sum(array_map(fn (CoverageBand $band) => $band->personMinutes(), $ofDay)),
                peakPeople: max(array_map(fn (CoverageBand $band) => $band->minPeople, $ofDay)),
                storeMinutes: array_sum(array_map(fn (CoverageBand $band) => $band->durationMinutes(), $ofDay)),
            );
        }

        return $days;
    }

    /**
     * Pessoas que precisam trabalhar neste dia, sem hora extra.
     */
    public function peopleNeeded(int $dailyMaxMinutes): int
    {
        return max($this->peakPeople, IntMath::ceilDiv($this->personMinutes, $dailyMaxMinutes));
    }
}
