<?php

namespace App\Domain\Scheduling\Solver;

use App\Domain\Rules\Models\RuleSet;
use App\Domain\Scheduling\Compliance\Demand;
use App\Domain\Scheduling\Compliance\PlannedShift;
use App\Domain\Scheduling\Compliance\StaffMember;
use App\Domain\Scheduling\Compliance\TimeWindow;
use App\Domain\Scheduling\Compliance\UnitInputs;
use App\Domain\Scheduling\Models\Schedule;
use App\Domain\Scheduling\Models\ScheduleRun;

/**
 * Monta o problema que o serviço de escalas resolve (POST /solve).
 *
 * Só vão ids e números: nomes, salários e e-mails ficam no Laravel (o serviço não
 * precisa deles). Contrato de exemplo: fixtures/solver/solve-request.example.json.
 */
final class SolverProblem
{
    /**
     * @return array{runId: string, callbackUrl: string, limits: array{spentSeconds: int, unimprovedSeconds: int}, rules: array<string, mixed>, shiftSettings: array{stepMinutes: int, workLengthsMinutes: list<int>}, employees: list<array<string, mixed>>, demands: list<array<string, int|null>>, pinned: list<array{employeeId: int, weekday: int, start: int, end: int, breakMinutes: int}>}
     */
    public function build(Schedule $schedule, ScheduleRun $run, RuleSet $ruleSet): array
    {
        return [
            'runId' => $run->public_id,
            'callbackUrl' => $this->callbackUrl($run),
            'limits' => [
                'spentSeconds' => (int) config('jornada.scheduling.spent_seconds'),
                'unimprovedSeconds' => (int) config('jornada.scheduling.unimproved_seconds'),
            ],
            'rules' => $this->rules($ruleSet),
            'shiftSettings' => $this->shiftSettings($ruleSet),
            'employees' => $this->employees($schedule),
            'demands' => $this->demands($schedule),
            'pinned' => $this->pinned($schedule),
        ];
    }

    public function callbackUrl(ScheduleRun $run): string
    {
        $base = config('services.solver.callback_url');
        $path = route('webhooks.solver', ['run' => $run->public_id], absolute: false);

        return is_string($base) && $base !== '' ? rtrim($base, '/').$path : url($path);
    }

    /**
     * @return array{weeklyMaxMinutes: int, dailyNormalMaxMinutes: int, dailyOvertimeMaxMinutes: int, workDaysPerWeek: int, interShiftRestMinutes: int, breaks: list<array{aboveMinutes: int, breakMinutes: int}>}
     */
    private function rules(RuleSet $ruleSet): array
    {
        $parameters = $ruleSet->parameters();

        return [
            'weeklyMaxMinutes' => $parameters->weeklyMaxMinutes,
            'dailyNormalMaxMinutes' => $parameters->dailyNormalMaxMinutes,
            'dailyOvertimeMaxMinutes' => $parameters->dailyOvertimeMaxMinutes,
            'workDaysPerWeek' => $parameters->workDaysPerWeek,
            'interShiftRestMinutes' => $ruleSet->interShiftRestMinutes(),
            'breaks' => array_map(fn (array $break) => [
                'aboveMinutes' => $break['above_minutes'],
                'breakMinutes' => $break['break_minutes'],
            ], $ruleSet->breaks()),
        ];
    }

    /**
     * Durações testadas: as do produto + jornada normal + normal com 1h e com todas as extras.
     *
     * @return array{stepMinutes: int, workLengthsMinutes: list<int>}
     */
    private function shiftSettings(RuleSet $ruleSet): array
    {
        $parameters = $ruleSet->parameters();
        $normal = $parameters->dailyNormalMaxMinutes;
        $maximum = $normal + $parameters->dailyOvertimeMaxMinutes;

        /** @var list<int> $configured */
        $configured = array_map('intval', (array) config('jornada.scheduling.work_lengths_minutes'));
        $lengths = array_merge($configured, [$normal, min($normal + 60, $maximum), $maximum]);
        $lengths = array_values(array_unique(array_filter($lengths, fn (int $length) => $length > 0 && $length <= $maximum)));
        sort($lengths);

        return [
            'stepMinutes' => (int) config('jornada.scheduling.step_minutes'),
            'workLengthsMinutes' => $lengths,
        ];
    }

    /**
     * @return list<array{id: int, contractWeeklyMinutes: int, skillIds: list<int>, unavailable: list<array{weekday: int, start: int, end: int}>, preferred: list<array{weekday: int, start: int, end: int}>, previousSundayEnd: int|null}>
     */
    private function employees(Schedule $schedule): array
    {
        $window = fn (TimeWindow $window) => ['weekday' => $window->weekday, 'start' => $window->start, 'end' => $window->end];

        return array_map(fn (StaffMember $member) => [
            'id' => $member->id,
            'contractWeeklyMinutes' => $member->contractWeeklyMinutes,
            'skillIds' => $member->skillIds,
            'unavailable' => array_map($window, $member->unavailable),
            'preferred' => array_map($window, $member->preferred),
            'previousSundayEnd' => $member->previousSundayEnd,
        ], UnitInputs::staff($schedule->unit_id, $schedule->week_start));
    }

    /**
     * Ajustes travados pelo gestor: o serviço os mantém e completa o resto.
     *
     * @return list<array{employeeId: int, weekday: int, start: int, end: int, breakMinutes: int}>
     */
    private function pinned(Schedule $schedule): array
    {
        return array_map(fn (PlannedShift $shift) => [
            'employeeId' => $shift->employeeId,
            'weekday' => $shift->weekday,
            'start' => $shift->start,
            'end' => $shift->end,
            'breakMinutes' => $shift->breakMinutes,
        ], UnitInputs::pinnedShifts($schedule));
    }

    /**
     * @return list<array{weekday: int, start: int, end: int, skillId: int|null, minPeople: int}>
     */
    private function demands(Schedule $schedule): array
    {
        return array_map(fn (Demand $demand) => [
            'weekday' => $demand->weekday,
            'start' => $demand->start,
            'end' => $demand->end,
            'skillId' => $demand->skillId,
            'minPeople' => $demand->minPeople,
        ], UnitInputs::demands($schedule->unit_id));
    }
}
