<?php

namespace App\Domain\Diagnostics;

/**
 * Faixa de cobertura: "na segunda, das 08:00 às 12:00, preciso de 3 pessoas".
 * Horários em minutos desde 00:00. Faixas que viram a madrugada ainda não são suportadas.
 */
final readonly class CoverageBand
{
    public const int MINUTES_PER_DAY = 1440;

    public const int MAX_PEOPLE = 100;

    public function __construct(
        public Weekday $weekday,
        public int $startMinute,
        public int $endMinute,
        public int $minPeople,
    ) {
        if ($startMinute < 0 || $endMinute > self::MINUTES_PER_DAY || $startMinute >= $endMinute) {
            throw new InvalidDiagnosticInput("Faixa de {$weekday->label()}: o início precisa ser antes do fim, dentro do mesmo dia.");
        }

        if ($minPeople < 1 || $minPeople > self::MAX_PEOPLE) {
            throw new InvalidDiagnosticInput('Cada faixa precisa de 1 a '.self::MAX_PEOPLE.' pessoas.');
        }
    }

    /**
     * @param  list<self>  $bands
     *
     * @throws InvalidDiagnosticInput
     */
    public static function assertNoOverlaps(array $bands): void
    {
        foreach ($bands as $i => $band) {
            foreach (array_slice($bands, $i + 1) as $other) {
                if ($band->overlaps($other)) {
                    throw new InvalidDiagnosticInput("Há faixas sobrepostas na {$band->weekday->label()}.");
                }
            }
        }
    }

    public function durationMinutes(): int
    {
        return $this->endMinute - $this->startMinute;
    }

    public function personMinutes(): int
    {
        return $this->durationMinutes() * $this->minPeople;
    }

    public function overlaps(self $other): bool
    {
        return $this->weekday === $other->weekday
            && $this->startMinute < $other->endMinute
            && $other->startMinute < $this->endMinute;
    }
}
