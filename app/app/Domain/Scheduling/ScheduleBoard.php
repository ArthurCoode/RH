<?php

namespace App\Domain\Scheduling;

use App\Domain\Diagnostics\Weekday;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\Skill;
use App\Domain\Rules\Models\RuleSet;
use App\Domain\Scheduling\Models\Schedule;
use App\Domain\Scheduling\Models\ScheduleRun;
use App\Domain\Scheduling\Models\Shift;
use App\Domain\Scheduling\Solver\ConstraintLabels;
use App\Support\BrazilianFormat;
use Carbon\CarbonImmutable;

/**
 * Monta a grade da tela (pessoas × dias) a partir de:
 * - a solução parcial do run em andamento (a grade se montando ao vivo), ou
 * - os turnos gravados da escala, quando nada está rodando.
 *
 * Fica fora do componente Livewire para ser testada sem tela.
 */
final class ScheduleBoard
{
    /**
     * @param  list<array{employeeId: int, weekday: int, start: int, end: int, breakMinutes: int, workMinutes: int}>  $assignments
     * @param  list<array{weekday: int, start: int, end: int, skillId: int|null, missing: int}>  $gaps
     * @param  list<array{constraint: string, count: int}>  $violations
     * @param  list<int>  $openWeekdays
     */
    private function __construct(
        public readonly CarbonImmutable $weekStart,
        private readonly array $assignments,
        private readonly array $gaps,
        private readonly array $violations,
        private readonly array $openWeekdays,
        private readonly int $unitId,
        private readonly RuleSet $ruleSet,
    ) {}

    /**
     * @param  ScheduleRun|null  $latestRun  run mais recente (pode estar montando)
     * @param  ScheduleRun|null  $lastDoneRun  último run concluído (buracos e regras da escala gravada)
     * @param  list<int>  $openWeekdays
     */
    public static function for(CarbonImmutable $weekStart, int $unitId, ?Schedule $schedule, ?ScheduleRun $latestRun, ?ScheduleRun $lastDoneRun, array $openWeekdays, RuleSet $ruleSet): self
    {
        $live = $latestRun !== null && $latestRun->isActive() && $latestRun->progress_count > 0;
        $source = $live ? $latestRun : $lastDoneRun;

        return new self(
            $weekStart,
            $live ? $latestRun->assignments() : self::storedAssignments($schedule),
            $source?->gaps() ?? [],
            $source?->hardViolations() ?? [],
            $openWeekdays,
            $unitId,
            $ruleSet,
        );
    }

    /**
     * @return list<array{employeeId: int, weekday: int, start: int, end: int, breakMinutes: int, workMinutes: int}>
     */
    private static function storedAssignments(?Schedule $schedule): array
    {
        if ($schedule === null) {
            return [];
        }

        $shifts = Shift::query()->where('schedule_id', $schedule->id)->orderBy('date')->orderBy('start_minute')->get();

        return array_values(array_map(fn (Shift $shift) => [
            'employeeId' => $shift->employee_id,
            'weekday' => $shift->date->dayOfWeekIso,
            'start' => $shift->start_minute,
            'end' => $shift->end_minute,
            'breakMinutes' => $shift->break_minutes,
            'workMinutes' => $shift->workMinutes(),
        ], $shifts->all()));
    }

    public function hasShifts(): bool
    {
        return $this->assignments !== [];
    }

    /**
     * @return list<array{weekday: int, short: string, date: string, open: bool, gaps: int}>
     */
    public function days(): array
    {
        $days = [];

        foreach (Weekday::cases() as $weekday) {
            $days[] = [
                'weekday' => $weekday->value,
                'short' => mb_substr($weekday->label(), 0, 3),
                'date' => $this->weekStart->addDays($weekday->value - 1)->format('d/m'),
                'open' => in_array($weekday->value, $this->openWeekdays, true),
                'gaps' => count(array_filter($this->gaps, fn (array $gap) => $gap['weekday'] === $weekday->value)),
            ];
        }

        return $days;
    }

    /**
     * Uma linha por pessoa ativa da unidade (e por quem tem turno, mesmo se desativado depois).
     *
     * @return list<array{id: int, name: string, role: string|null, cells: array<int, array{time: string, detail: string, key: string}|null>, week: string, overtime: string|null, daysOff: int}>
     */
    public function rows(): array
    {
        $byEmployee = [];

        foreach ($this->assignments as $assignment) {
            $byEmployee[$assignment['employeeId']][$assignment['weekday']] = $assignment;
        }

        $employees = Employee::query()
            ->where('unit_id', $this->unitId)
            ->where(fn ($query) => $query->where('active', true)->orWhereIn('id', array_keys($byEmployee)))
            ->orderBy('name')
            ->get();

        $weeklyMax = $this->ruleSet->parameters()->weeklyMaxMinutes;
        $rows = [];

        foreach ($employees as $employee) {
            $cells = [];
            $weekMinutes = 0;

            foreach (Weekday::cases() as $weekday) {
                $assignment = $byEmployee[$employee->id][$weekday->value] ?? null;

                if ($assignment === null) {
                    $cells[$weekday->value] = null;

                    continue;
                }

                $weekMinutes += $assignment['workMinutes'];
                $cells[$weekday->value] = [
                    'time' => BrazilianFormat::minutesToTime($assignment['start']).'–'.BrazilianFormat::minutesToTime($assignment['end']),
                    'detail' => BrazilianFormat::duration($assignment['workMinutes'])
                        .($assignment['breakMinutes'] > 0 ? ' · intervalo '.BrazilianFormat::duration($assignment['breakMinutes']) : ''),
                    'key' => $assignment['start'].'-'.$assignment['end'],
                ];
            }

            $base = min($employee->contract_weekly_minutes, $weeklyMax);
            $overtime = max(0, $weekMinutes - $base);

            $rows[] = [
                'id' => $employee->id,
                'name' => $employee->name,
                'role' => $employee->role_title,
                'cells' => $cells,
                'week' => BrazilianFormat::duration($weekMinutes),
                'overtime' => $overtime > 0 ? BrazilianFormat::duration($overtime) : null,
                'daysOff' => 7 - count(array_filter($cells)),
            ];
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    public function gapMessages(): array
    {
        $skillNames = Skill::query()
            ->whereIn('id', array_filter(array_column($this->gaps, 'skillId')))
            ->pluck('name', 'id');

        return array_map(function (array $gap) use ($skillNames): string {
            $who = $gap['missing'] === 1 ? '1 pessoa' : "{$gap['missing']} pessoas";
            $skill = $gap['skillId'] !== null ? ' com '.($skillNames[$gap['skillId']] ?? 'a competência exigida') : '';

            return Weekday::from($gap['weekday'])->label().', das '
                .BrazilianFormat::minutesToTime($gap['start']).' às '.BrazilianFormat::minutesToTime($gap['end'])
                .": faltou {$who}{$skill}.";
        }, $this->gaps);
    }

    /**
     * @return list<string>
     */
    public function violationMessages(): array
    {
        return array_map(
            fn (array $violation) => ConstraintLabels::for($violation['constraint']).' ('.$violation['count'].')',
            $this->violations,
        );
    }
}
