<?php

namespace App\Domain\Diagnostics;

final readonly class DiagnosticResult
{
    public function __construct(
        public int $requiredWeeklyPersonMinutes,
        public int $capacityWeeklyMinutes,
        public int $requiredEmployees,
        public int $currentEmployees,
        public int $hiresNeeded,
        public Scenario $hire,
        public Scenario $overtime,
        public Scenario $reduceHours,
        public DiagnosticParameters $parameters,
    ) {}

    public function isCovered(): bool
    {
        return $this->hiresNeeded === 0;
    }

    /**
     * @return list<Scenario>
     */
    public function scenarios(): array
    {
        return [$this->hire, $this->overtime, $this->reduceHours];
    }

    /**
     * Retrato serializável (sem dados pessoais), usado para guardar junto ao lead.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'required_weekly_person_minutes' => $this->requiredWeeklyPersonMinutes,
            'capacity_weekly_minutes' => $this->capacityWeeklyMinutes,
            'required_employees' => $this->requiredEmployees,
            'current_employees' => $this->currentEmployees,
            'hires_needed' => $this->hiresNeeded,
            'scenarios' => array_map(fn (Scenario $scenario) => [
                'kind' => $scenario->kind->value,
                'viable' => $scenario->viable,
                'quantity' => $scenario->quantity,
                'monthly_cost_cents' => $scenario->monthlyCostCents,
                'reason' => $scenario->reason?->value,
            ], $this->scenarios()),
        ];
    }
}
