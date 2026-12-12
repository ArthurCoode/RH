<?php

namespace App\Domain\Scheduling\Compliance;

use InvalidArgumentException;

/**
 * Confere uma semana de turnos contra as regras de jornada, sem banco e sem tela:
 * recebe números, devolve o relatório. É o que avisa o gestor na hora, durante a edição.
 *
 * A conta é a mesma do serviço de escalas (HardRuleChecker.java e as restrições do
 * Timefold). Os casos em fixtures/rules são conferidos pelos dois lados no CI.
 *
 * A semana anterior entra pelo horário de saída no domingo (StaffMember::previousSundayEnd),
 * para o descanso de domingo para segunda.
 */
final class ScheduleValidator
{
    /** Pedaços de cobertura, iguais aos do serviço (ProblemFactory.SLOT_MINUTES). */
    public const int SLOT_MINUTES = 15;

    private const int DAY_MINUTES = 24 * 60;

    /**
     * @param  list<StaffMember>  $staff
     * @param  list<Demand>  $demands
     * @param  list<PlannedShift>  $shifts  no máximo um turno por pessoa por dia
     * @param  bool  $withGaps  false pula o cálculo de cobertura (checagens rápidas, ex.: ao arrastar)
     */
    public function validate(WeekRules $rules, array $staff, array $demands, array $shifts, bool $withGaps = true): ComplianceReport
    {
        $members = [];
        foreach ($staff as $member) {
            $members[$member->id] = $member;
        }

        $byEmployee = $this->groupByEmployee($shifts);
        $violations = [];
        $warnings = [];

        foreach ($shifts as $shift) {
            $member = $members[$shift->employeeId] ?? null;

            if ($member !== null) {
                $conflict = $member->unavailableMinutes($shift);
                if ($conflict > 0) {
                    $window = $member->firstUnavailableWindow($shift);
                    $violations[] = new Finding(ComplianceRule::Unavailable, $shift->employeeId, $shift->weekday, $conflict, [
                        'start' => $shift->start,
                        'end' => $shift->end,
                        'windowStart' => $window->start ?? 0,
                        'windowEnd' => $window->end ?? 0,
                    ]);
                }

                $outside = $member->minutesOutsidePreferred($shift);
                if ($outside > 0) {
                    $warnings[] = new Finding(ComplianceRule::OutsidePreferredHours, $shift->employeeId, $shift->weekday, $outside);
                }
            }

            if ($member?->previousSundayEnd !== null && $shift->weekday === 1) {
                $rest = self::DAY_MINUTES - $member->previousSundayEnd + $shift->start;
                if ($rest < $rules->interShiftRestMinutes) {
                    $violations[] = new Finding(ComplianceRule::RestAfterPreviousWeek, $shift->employeeId, 1, $rules->interShiftRestMinutes - $rest, [
                        'previousEnd' => $member->previousSundayEnd,
                        'nextStart' => $shift->start,
                        'rest' => $rest,
                        'limit' => $rules->interShiftRestMinutes,
                    ]);
                }
            }

            $work = $shift->workMinutes();

            if ($work > $rules->dailyMaxMinutes()) {
                $violations[] = new Finding(ComplianceRule::DailyMaximum, $shift->employeeId, $shift->weekday, $work - $rules->dailyMaxMinutes(), [
                    'work' => $work,
                    'limit' => $rules->dailyMaxMinutes(),
                ]);
            }

            if ($work > $rules->dailyNormalMaxMinutes) {
                $warnings[] = new Finding(ComplianceRule::DailyOvertime, $shift->employeeId, $shift->weekday, $work - $rules->dailyNormalMaxMinutes);
            }
        }

        foreach ($byEmployee as $employeeId => $days) {
            if (count($days) > $rules->workDaysPerWeek) {
                $violations[] = new Finding(ComplianceRule::WeeklyRestDays, $employeeId, null, count($days) - $rules->workDaysPerWeek, [
                    'days' => count($days),
                    'limit' => $rules->workDaysPerWeek,
                ]);
            }

            foreach ($days as $weekday => $today) {
                $tomorrow = $days[$weekday + 1] ?? null;
                if ($tomorrow === null) {
                    continue;
                }

                $rest = self::DAY_MINUTES - $today->end + $tomorrow->start;
                if ($rest < $rules->interShiftRestMinutes) {
                    $violations[] = new Finding(ComplianceRule::RestBetweenShifts, $employeeId, $tomorrow->weekday, $rules->interShiftRestMinutes - $rest, [
                        'previousEnd' => $today->end,
                        'nextStart' => $tomorrow->start,
                        'rest' => $rest,
                        'limit' => $rules->interShiftRestMinutes,
                    ]);
                }
            }
        }

        foreach ($staff as $member) {
            $worked = array_sum(array_map(fn (PlannedShift $shift) => $shift->workMinutes(), $byEmployee[$member->id] ?? []));
            $base = $member->baseWeeklyMinutes($rules);

            if ($worked > $base) {
                $warnings[] = new Finding(ComplianceRule::WeeklyOvertime, $member->id, null, $worked - $base);
            } elseif ($worked < $base) {
                $warnings[] = new Finding(ComplianceRule::UnusedContractHours, $member->id, null, $base - $worked);
            }
        }

        return new ComplianceReport(
            $this->sorted($violations),
            $this->sorted($warnings),
            $withGaps ? $this->gaps($members, $demands, $shifts) : [],
        );
    }

    /**
     * @param  list<PlannedShift>  $shifts
     * @return array<int, array<int, PlannedShift>> pessoa → dia da semana → turno
     */
    private function groupByEmployee(array $shifts): array
    {
        $grouped = [];

        foreach ($shifts as $shift) {
            if (isset($grouped[$shift->employeeId][$shift->weekday])) {
                throw new InvalidArgumentException('Uma pessoa só pode ter um turno por dia.');
            }
            $grouped[$shift->employeeId][$shift->weekday] = $shift;
        }

        foreach ($grouped as &$days) {
            ksort($days);
        }

        return $grouped;
    }

    /**
     * Mesma conta do serviço: cada faixa vira pedaços de 15 min (repetidos: vale a maior
     * exigência); em cada pedaço, conta quem está presente com a competência; pedaços
     * seguidos com a mesma falta viram uma faixa só.
     *
     * @param  array<int, StaffMember>  $members
     * @param  list<Demand>  $demands
     * @param  list<PlannedShift>  $shifts
     * @return list<CoverageGap>
     */
    private function gaps(array $members, array $demands, array $shifts): array
    {
        /** @var array<string, array{weekday: int, start: int, end: int, skillId: int|null, required: int}> $slots */
        $slots = [];

        foreach ($demands as $demand) {
            for ($from = $demand->start; $from < $demand->end; $from += self::SLOT_MINUTES) {
                $to = min($from + self::SLOT_MINUTES, $demand->end);
                $key = $demand->weekday.'-'.($demand->skillId ?? 'all').'-'.$from.'-'.$to;
                $required = max($slots[$key]['required'] ?? 0, $demand->minPeople);
                $slots[$key] = ['weekday' => $demand->weekday, 'start' => $from, 'end' => $to, 'skillId' => $demand->skillId, 'required' => $required];
            }
        }

        usort($slots, fn (array $a, array $b) => [$a['weekday'], $a['skillId'] ?? -1, $a['start']] <=> [$b['weekday'], $b['skillId'] ?? -1, $b['start']]);

        $gaps = [];

        foreach ($slots as $slot) {
            $present = 0;
            foreach ($shifts as $shift) {
                $member = $members[$shift->employeeId] ?? null;
                if ($shift->weekday === $slot['weekday'] && $shift->covers($slot['start'], $slot['end']) && $member?->hasSkill($slot['skillId'])) {
                    $present++;
                }
            }

            $missing = max(0, $slot['required'] - $present);
            if ($missing === 0) {
                continue;
            }

            $last = array_key_last($gaps);
            $previous = $last === null ? null : $gaps[$last];

            if ($previous !== null && $previous->weekday === $slot['weekday'] && $previous->skillId === $slot['skillId']
                && $previous->end === $slot['start'] && $previous->missing === $missing) {
                $gaps[$last] = new CoverageGap($previous->weekday, $previous->start, $slot['end'], $previous->skillId, $missing);

                continue;
            }

            $gaps[] = new CoverageGap($slot['weekday'], $slot['start'], $slot['end'], $slot['skillId'], $missing);
        }

        return $gaps;
    }

    /**
     * Ordem estável: dia (as da semana no fim), pessoa, regra.
     *
     * @param  list<Finding>  $findings
     * @return list<Finding>
     */
    private function sorted(array $findings): array
    {
        $order = array_flip(array_map(fn (ComplianceRule $rule) => $rule->value, ComplianceRule::cases()));

        usort($findings, fn (Finding $a, Finding $b) => [$a->weekday ?? 8, $a->employeeId, $order[$a->rule->value]]
            <=> [$b->weekday ?? 8, $b->employeeId, $order[$b->rule->value]]);

        return $findings;
    }
}
