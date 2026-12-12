<?php

namespace App\Domain\Scheduling\Solver;

use App\Domain\Coverage\Models\CoverageNeed;
use App\Domain\Employees\Enums\AvailabilityKind;
use App\Domain\Employees\Models\Availability;
use App\Domain\Employees\Models\Employee;
use App\Domain\Rules\Models\RuleSet;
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
     * @return array{runId: string, callbackUrl: string, limits: array{spentSeconds: int, unimprovedSeconds: int}, rules: array<string, mixed>, shiftSettings: array{stepMinutes: int, workLengthsMinutes: list<int>}, employees: list<array<string, mixed>>, demands: list<array<string, int|null>>}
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
     * @return list<array{id: int, contractWeeklyMinutes: int, skillIds: list<int>, unavailable: list<array{weekday: int, start: int, end: int}>, preferred: list<array{weekday: int, start: int, end: int}>}>
     */
    private function employees(Schedule $schedule): array
    {
        $employees = Employee::query()
            ->active()
            ->where('unit_id', $schedule->unit_id)
            ->with(['skills:id', 'availabilities'])
            ->orderBy('id')
            ->get();

        return array_values(array_map(fn (Employee $employee) => [
            'id' => $employee->id,
            'contractWeeklyMinutes' => $employee->contract_weekly_minutes,
            'skillIds' => array_values(array_map(fn ($skill) => (int) $skill->id, $employee->skills->all())),
            'unavailable' => $this->windows($employee, AvailabilityKind::Unavailable),
            'preferred' => $this->windows($employee, AvailabilityKind::Preferred),
        ], $employees->all()));
    }

    /**
     * @return list<array{weekday: int, start: int, end: int}>
     */
    private function windows(Employee $employee, AvailabilityKind $kind): array
    {
        $windows = $employee->availabilities->filter(fn (Availability $availability) => $availability->kind === $kind);

        return array_values(array_map(fn (Availability $availability) => [
            'weekday' => $availability->weekday->value,
            'start' => $availability->start_minute,
            'end' => $availability->end_minute,
        ], $windows->all()));
    }

    /**
     * @return list<array{weekday: int, start: int, end: int, skillId: int|null, minPeople: int}>
     */
    private function demands(Schedule $schedule): array
    {
        $needs = CoverageNeed::query()
            ->where('unit_id', $schedule->unit_id)
            ->orderBy('weekday')
            ->orderBy('start_minute')
            ->orderBy('skill_id')
            ->get();

        return array_values(array_map(fn (CoverageNeed $need) => [
            'weekday' => $need->weekday->value,
            'start' => $need->start_minute,
            'end' => $need->end_minute,
            'skillId' => $need->skill_id,
            'minPeople' => $need->min_people,
        ], $needs->all()));
    }
}
