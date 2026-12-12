<?php

namespace App\Domain\Diagnostics;

use App\Support\IntMath;

/**
 * Diagnóstico 5x2: quantas pessoas faltam e quanto custa cada saída.
 *
 * Fórmulas e justificativas: docs/plano.md, seção 7. Tudo em minutos e
 * centavos inteiros (ADR 0004). O resultado é um PISO: o solver (Fase 3)
 * dá o número exato, considerando o encaixe dos turnos dentro do dia.
 */
final class DiagnosticCalculator
{
    public function calculate(DiagnosticInput $input, ?DiagnosticParameters $parameters = null): DiagnosticResult
    {
        $parameters ??= DiagnosticParameters::forStage($input->stage);
        $days = DayDemand::fromBands($input->bands);
        $requiredEmployees = $this->requiredEmployees($input->bands, $parameters);

        $hiresNeeded = max(0, $requiredEmployees - $input->currentEmployees);

        return new DiagnosticResult(
            requiredWeeklyPersonMinutes: array_sum(array_map(fn (DayDemand $day) => $day->personMinutes, $days)),
            capacityWeeklyMinutes: $input->currentEmployees * $parameters->weeklyMaxMinutes,
            requiredEmployees: $requiredEmployees,
            currentEmployees: $input->currentEmployees,
            hiresNeeded: $hiresNeeded,
            hire: Scenario::viable(ScenarioKind::Hire, $hiresNeeded, $this->hireMonthlyCost($hiresNeeded, $input)),
            overtime: $hiresNeeded === 0
                ? Scenario::viable(ScenarioKind::Overtime, 0, 0)
                : $this->overtimeScenario($days, $input, $parameters),
            reduceHours: $hiresNeeded === 0
                ? Scenario::viable(ScenarioKind::ReduceHours, 0, 0)
                : $this->reduceHoursScenario($days, $input->currentEmployees, $parameters),
            parameters: $parameters,
        );
    }

    /**
     * Piso de pessoas para cobrir as faixas sem hora extra. Também usado no
     * cadastro da cobertura da unidade ("você precisa de pelo menos N pessoas").
     *
     * @param  list<CoverageBand>  $bands
     */
    public function requiredEmployees(array $bands, DiagnosticParameters $parameters): int
    {
        $peopleByDay = array_map(
            fn (DayDemand $day) => $day->peopleNeeded($parameters->dailyNormalMaxMinutes),
            DayDemand::fromBands($bands),
        );

        return max(
            IntMath::ceilDiv(array_sum($peopleByDay), $parameters->workDaysPerWeek), // piso por dias
            max(0, ...$peopleByDay),                                                     // piso de pico
        );
    }

    private function hireMonthlyCost(int $hires, DiagnosticInput $input): int
    {
        return IntMath::roundDiv($hires * $input->averageSalaryCents * (100 + $input->chargesPercent), 100);
    }

    /**
     * Cobrir com a equipe atual + hora extra.
     *
     * 1. Cada dia recebe o mínimo de pessoas para não passar do teto diário de extras.
     * 2. As pessoas-dia que sobram vão, uma a uma, para o dia com mais extra pendente
     *    (cada pessoa reduz até uma jornada de extra; a escolha gulosa minimiza o total).
     *
     * @param  array<int, DayDemand>  $days
     */
    private function overtimeScenario(array $days, DiagnosticInput $input, DiagnosticParameters $p): Scenario
    {
        $team = $input->currentEmployees;

        if ($team === 0) {
            return Scenario::infeasible(ScenarioKind::Overtime, InfeasibilityReason::NoEmployees);
        }

        if ($this->peaksExceedTeam($days, $team, $p)) {
            return Scenario::infeasible(ScenarioKind::Overtime, InfeasibilityReason::PeakExceedsTeam);
        }

        $maxPerPersonPerDay = $p->dailyNormalMaxMinutes + $p->dailyOvertimeMaxMinutes;
        $people = array_map(fn (DayDemand $day) => $day->peopleNeeded($maxPerPersonPerDay), $days);

        $spareDays = $team * $p->workDaysPerWeek - array_sum($people);

        if ($spareDays < 0 || max(0, ...$people) > $team) {
            return Scenario::infeasible(ScenarioKind::Overtime, InfeasibilityReason::ExceedsDailyOvertimeLimit);
        }

        $daily = $p->dailyNormalMaxMinutes;

        for (; $spareDays > 0; $spareDays--) {
            $target = null;
            $targetOvertime = 0;

            foreach ($days as $day => $dayDemand) {
                $overtime = $this->dayOvertime($dayDemand, $people[$day], $daily);

                if ($people[$day] < $team && $overtime > $targetOvertime) {
                    $target = $day;
                    $targetOvertime = $overtime;
                }
            }

            if ($target === null) {
                break;
            }

            $people[$target]++;
        }

        $weeklyOvertimeMinutes = 0;

        foreach ($days as $day => $dayDemand) {
            $weeklyOvertimeMinutes += $this->dayOvertime($dayDemand, $people[$day], $daily);
        }

        return Scenario::viable(
            ScenarioKind::Overtime,
            $weeklyOvertimeMinutes,
            $this->overtimeMonthlyCost($weeklyOvertimeMinutes, $input, $p),
        );
    }

    /**
     * Minutos de extra num dia: o que a demanda passa da jornada normal de quem trabalha.
     */
    private function dayOvertime(DayDemand $day, int $people, int $dailyNormalMinutes): int
    {
        return max(0, $day->personMinutes - $people * $dailyNormalMinutes);
    }

    /**
     * custo = minutos × (salário / divisor) × (1 + adicional) × 52/12 × (1 + encargos)
     * Uma única divisão no fim, para não acumular arredondamento.
     */
    private function overtimeMonthlyCost(int $weeklyMinutes, DiagnosticInput $input, DiagnosticParameters $p): int
    {
        $numerator = $weeklyMinutes
            * $input->averageSalaryCents
            * (100 + $p->overtimePremiumPercent)
            * DiagnosticParameters::WEEKS_PER_MONTH_NUMERATOR
            * (100 + $input->chargesPercent);

        $denominator = $p->monthlyDivisorMinutes()
            * DiagnosticParameters::WEEKS_PER_MONTH_DENOMINATOR
            * 100 * 100;

        return IntMath::roundDiv($numerator, $denominator);
    }

    /**
     * Quanto horário de funcionamento cortar para a equipe atual bastar sem extras.
     *
     * Reduzir uma pessoa num dia exige baixar a demanda desse dia para
     * (pessoas − 1) × jornada. O corte mais barato vem primeiro. Dias presos ao
     * pico não podem ser reduzidos cortando horário.
     *
     * @param  array<int, DayDemand>  $days
     */
    private function reduceHoursScenario(array $days, int $team, DiagnosticParameters $p): Scenario
    {
        if ($team === 0) {
            return Scenario::infeasible(ScenarioKind::ReduceHours, InfeasibilityReason::NoEmployees);
        }

        if ($this->peaksExceedTeam($days, $team, $p)) {
            return Scenario::infeasible(ScenarioKind::ReduceHours, InfeasibilityReason::PeakExceedsTeam);
        }

        $daily = $p->dailyNormalMaxMinutes;
        $demand = array_map(fn (DayDemand $day) => $day->personMinutes, $days);
        $people = array_map(fn (DayDemand $day) => $day->peopleNeeded($daily), $days);

        // Nenhum dia pode precisar de mais gente do que a equipe inteira.
        foreach ($people as $day => $count) {
            if ($count > $team) {
                $demand[$day] = $team * $daily;
                $people[$day] = $team;
            }
        }

        while (array_sum($people) > $team * $p->workDaysPerWeek) {
            $cheapest = null;
            $cheapestCut = PHP_INT_MAX;

            foreach ($days as $day => $dayDemand) {
                if ($people[$day] <= $dayDemand->peakPeople) {
                    continue;
                }

                $cut = $demand[$day] - ($people[$day] - 1) * $daily;

                if ($cut < $cheapestCut) {
                    $cheapest = $day;
                    $cheapestCut = $cut;
                }
            }

            if ($cheapest === null) {
                return Scenario::infeasible(ScenarioKind::ReduceHours, InfeasibilityReason::PeakExceedsTeam);
            }

            $demand[$cheapest] -= $cheapestCut;
            $people[$cheapest]--;
        }

        // Converte pessoa-minutos cortados em minutos de loja, pela média de pessoas do dia.
        $storeMinutesToCut = 0;

        foreach ($days as $day => $dayDemand) {
            $cutPersonMinutes = $dayDemand->personMinutes - $demand[$day];

            if ($cutPersonMinutes > 0) {
                $storeMinutesToCut += min(
                    $dayDemand->storeMinutes,
                    IntMath::ceilDiv($cutPersonMinutes * $dayDemand->storeMinutes, $dayDemand->personMinutes),
                );
            }
        }

        return Scenario::viable(ScenarioKind::ReduceHours, $storeMinutesToCut, 0);
    }

    /**
     * Picos simultâneos que a equipe não comporta: algum dia pede mais gente que a
     * equipe toda, ou os picos somados pedem mais dias de trabalho que a equipe tem.
     *
     * @param  array<int, DayDemand>  $days
     */
    private function peaksExceedTeam(array $days, int $team, DiagnosticParameters $p): bool
    {
        $peaks = array_map(fn (DayDemand $day) => $day->peakPeople, $days);

        return max(0, ...$peaks) > $team || array_sum($peaks) > $team * $p->workDaysPerWeek;
    }
}
