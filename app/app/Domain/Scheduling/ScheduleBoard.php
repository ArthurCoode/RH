<?php

namespace App\Domain\Scheduling;

use App\Domain\Diagnostics\Weekday;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\Skill;
use App\Domain\Rules\Models\RuleSet;
use App\Domain\Scheduling\Compliance\ComplianceMessages;
use App\Domain\Scheduling\Compliance\ComplianceReport;
use App\Domain\Scheduling\Compliance\ComplianceRule;
use App\Domain\Scheduling\Compliance\CoverageGap;
use App\Domain\Scheduling\Compliance\Finding;
use App\Domain\Scheduling\Compliance\ScheduleValidator;
use App\Domain\Scheduling\Compliance\UnitInputs;
use App\Domain\Scheduling\Compliance\WeekRules;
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
 * Com os turnos gravados, as pendências vêm do validador em PHP (ScheduleValidator),
 * com nome e motivo; durante a geração, vêm do serviço de escalas.
 *
 * Fica fora do componente Livewire para ser testada sem tela.
 */
final class ScheduleBoard
{
    /**
     * @param  list<array{employeeId: int, weekday: int, start: int, end: int, breakMinutes: int, workMinutes: int, pinned?: bool}>  $assignments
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
        private readonly ?ComplianceReport $report,
    ) {}

    /**
     * @param  ScheduleRun|null  $latestRun  run mais recente (pode estar montando)
     * @param  ScheduleRun|null  $lastDoneRun  último run concluído (buracos e regras da escala gravada)
     * @param  list<int>  $openWeekdays
     */
    public static function for(CarbonImmutable $weekStart, int $unitId, ?Schedule $schedule, ?ScheduleRun $latestRun, ?ScheduleRun $lastDoneRun, array $openWeekdays, RuleSet $ruleSet): self
    {
        $live = $latestRun !== null && $latestRun->isActive() && $latestRun->progress_count > 0;

        if ($live) {
            return new self($weekStart, $latestRun->assignments(), $latestRun->gaps(), $latestRun->hardViolations(), $openWeekdays, $unitId, $ruleSet, null);
        }

        $assignments = self::storedAssignments($schedule);
        $report = $schedule !== null && $assignments !== []
            ? (new ScheduleValidator)->validate(
                WeekRules::fromRuleSet($ruleSet),
                UnitInputs::staff($unitId, $weekStart),
                UnitInputs::demands($unitId),
                UnitInputs::shifts($schedule),
            )
            : null;

        return new self($weekStart, $assignments, $lastDoneRun?->gaps() ?? [], $lastDoneRun?->hardViolations() ?? [], $openWeekdays, $unitId, $ruleSet, $report);
    }

    /**
     * @return list<array{employeeId: int, weekday: int, start: int, end: int, breakMinutes: int, workMinutes: int, pinned: bool}>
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
            'pinned' => $shift->pinned,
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
                'gaps' => count(array_filter($this->coverageGaps(), fn (CoverageGap $gap) => $gap->weekday === $weekday->value)),
            ];
        }

        return $days;
    }

    /**
     * Uma linha por pessoa ativa da unidade (e por quem tem turno, mesmo se desativado depois).
     *
     * @return list<array{id: int, name: string, role: string|null, cells: array<int, array{time: string, detail: string, key: string, alert: bool, pinned: bool, label: string}|null>, week: string, overtime: string|null, daysOff: int, weekAlert: bool}>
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
                    'alert' => $this->report !== null && $this->report->violationsFor($employee->id, $weekday->value) !== [],
                    'pinned' => $assignment['pinned'] ?? false,
                    'label' => BrazilianFormat::minutesToTime($assignment['start']).' às '.BrazilianFormat::minutesToTime($assignment['end']),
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
                'weekAlert' => $this->report !== null && array_filter(
                    $this->report->violationsFor($employee->id),
                    fn (Finding $finding) => $finding->weekday === null,
                ) !== [],
            ];
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    public function gapMessages(): array
    {
        $gaps = $this->coverageGaps();
        $skillNames = Skill::query()
            ->whereIn('id', array_filter(array_map(fn (CoverageGap $gap) => $gap->skillId, $gaps)))
            ->pluck('name', 'id')
            ->all();

        $messages = new ComplianceMessages([], $skillNames);

        return array_map(fn (CoverageGap $gap) => $messages->gap($gap), $gaps);
    }

    /**
     * Com a escala gravada: uma frase por regra quebrada, com nome e motivo.
     * Durante a geração: a contagem por regra que o serviço mandou.
     *
     * @return list<string>
     */
    public function violationMessages(): array
    {
        if ($this->report === null) {
            return array_map(
                fn (array $violation) => ConstraintLabels::for($violation['constraint']).' ('.$violation['count'].')',
                $this->violations,
            );
        }

        $names = Employee::query()
            ->whereIn('id', array_unique(array_map(fn (Finding $finding) => $finding->employeeId, $this->report->violations)))
            ->pluck('name', 'id')
            ->all();

        $messages = new ComplianceMessages($names);

        return array_map(fn (Finding $finding) => $messages->finding($finding), $this->report->violations);
    }

    public function report(): ?ComplianceReport
    {
        return $this->report;
    }

    public function pinnedCount(): int
    {
        return count(array_filter($this->assignments, fn (array $assignment) => $assignment['pinned'] ?? false));
    }

    /**
     * Painel de conferência (F4-E5): três blocos, cada item com o alvo que ele destaca na
     * grade ("cell-pessoa-dia", "row-pessoa" ou "day-dia"). Durante a geração, os itens
     * vêm do serviço e não têm alvo.
     *
     * @return array{violations: list<array{message: string, target: string|null}>, gaps: list<array{message: string, target: string|null}>, warnings: list<array{message: string, target: string|null}>}
     */
    public function panel(): array
    {
        $gapMessages = $this->gapMessages();
        $gaps = [];
        foreach ($this->coverageGaps() as $index => $gap) {
            $gaps[] = ['message' => $gapMessages[$index], 'target' => 'day-'.$gap->weekday];
        }

        if ($this->report === null) {
            return [
                'violations' => array_map(fn (string $message) => ['message' => $message, 'target' => null], $this->violationMessages()),
                'gaps' => $gaps,
                'warnings' => [],
            ];
        }

        $warnings = array_values(array_filter(
            $this->report->warnings,
            fn (Finding $finding) => $finding->rule !== ComplianceRule::UnusedContractHours,
        ));
        $people = array_unique(array_map(fn (Finding $finding) => $finding->employeeId, array_merge($this->report->violations, $warnings)));
        $messages = new ComplianceMessages(Employee::query()->whereIn('id', $people)->pluck('name', 'id')->all());
        $item = fn (Finding $finding) => [
            'message' => $messages->finding($finding),
            'target' => $finding->weekday !== null ? 'cell-'.$finding->employeeId.'-'.$finding->weekday : 'row-'.$finding->employeeId,
        ];

        return [
            'violations' => array_map($item, $this->report->violations),
            'gaps' => $gaps,
            'warnings' => array_map($item, $warnings),
        ];
    }

    /**
     * @return list<CoverageGap>
     */
    private function coverageGaps(): array
    {
        if ($this->report !== null) {
            return $this->report->gaps;
        }

        return array_map(
            fn (array $gap) => new CoverageGap($gap['weekday'], $gap['start'], $gap['end'], $gap['skillId'], $gap['missing']),
            $this->gaps,
        );
    }
}
