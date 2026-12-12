<?php

namespace App\Domain\Diagnostics;

/**
 * Uma das três saídas para a falta de gente.
 *
 * $quantity depende do tipo:
 * - Hire: pessoas a contratar;
 * - Overtime: minutos de hora extra por semana;
 * - ReduceHours: minutos de funcionamento a cortar por semana.
 */
final readonly class Scenario
{
    private function __construct(
        public ScenarioKind $kind,
        public bool $viable,
        public int $quantity,
        public ?int $monthlyCostCents,
        public ?InfeasibilityReason $reason,
    ) {}

    public static function viable(ScenarioKind $kind, int $quantity, int $monthlyCostCents): self
    {
        return new self($kind, true, $quantity, $monthlyCostCents, null);
    }

    public static function infeasible(ScenarioKind $kind, InfeasibilityReason $reason): self
    {
        return new self($kind, false, 0, null, $reason);
    }
}
