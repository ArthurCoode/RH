<?php

namespace App\Domain\Scheduling\Compliance;

use App\Domain\Coverage\Models\CoverageNeed;
use App\Domain\Employees\Enums\AvailabilityKind;
use App\Domain\Employees\Models\Availability;
use App\Domain\Employees\Models\Employee;
use App\Domain\Scheduling\Models\Schedule;
use App\Domain\Scheduling\Models\Shift;
use Carbon\CarbonInterface;

/**
 * Lê do banco a equipe, a cobertura e os turnos de uma unidade, no formato do validador.
 * O pedido ao serviço de escalas (SolverProblem) usa a mesma leitura: os dois lados
 * enxergam exatamente a mesma equipe e a mesma cobertura.
 */
final class UnitInputs
{
    /**
     * Pessoas ativas da unidade, por id. Com a semana, cada uma leva a hora em que saiu no
     * domingo anterior (para o descanso de domingo para segunda).
     *
     * @return list<StaffMember>
     */
    public static function staff(int $unitId, ?CarbonInterface $weekStart = null): array
    {
        $sundayEnds = $weekStart === null ? [] : self::previousSundayEnds($unitId, $weekStart);

        $employees = Employee::query()
            ->active()
            ->where('unit_id', $unitId)
            ->with(['skills:id', 'availabilities'])
            ->orderBy('id')
            ->get();

        return array_values(array_map(fn (Employee $employee) => new StaffMember(
            $employee->id,
            $employee->contract_weekly_minutes,
            array_values(array_map(fn ($skill) => (int) $skill->id, $employee->skills->all())),
            self::windows($employee, AvailabilityKind::Unavailable),
            self::windows($employee, AvailabilityKind::Preferred),
            $sundayEnds[$employee->id] ?? null,
        ), $employees->all()));
    }

    /**
     * Turnos travados da escala (ajustes do gestor), de pessoas ativas da unidade.
     *
     * @return list<PlannedShift>
     */
    public static function pinnedShifts(Schedule $schedule): array
    {
        $shifts = Shift::query()
            ->where('schedule_id', $schedule->id)
            ->where('pinned', true)
            ->whereHas('employee', fn ($query) => $query->active()->where('unit_id', $schedule->unit_id))
            ->orderBy('date')
            ->get();

        return array_values(array_map(fn (Shift $shift) => self::planned($shift), $shifts->all()));
    }

    /**
     * Saída de cada pessoa no domingo antes da semana (escala da semana anterior).
     *
     * @return array<int, int> id da pessoa → minuto de saída
     */
    public static function previousSundayEnds(int $unitId, CarbonInterface $weekStart): array
    {
        $previous = Schedule::query()
            ->where('unit_id', $unitId)
            ->whereDate('week_start', $weekStart->copy()->subWeek()->toDateString())
            ->first();

        if ($previous === null) {
            return [];
        }

        return Shift::query()
            ->where('schedule_id', $previous->id)
            ->whereDate('date', $weekStart->copy()->subDay()->toDateString())
            ->pluck('end_minute', 'employee_id')
            ->map(fn ($end) => (int) $end)
            ->all();
    }

    /**
     * @return list<Demand>
     */
    public static function demands(int $unitId): array
    {
        $needs = CoverageNeed::query()
            ->where('unit_id', $unitId)
            ->orderBy('weekday')
            ->orderBy('start_minute')
            ->orderBy('skill_id')
            ->get();

        return array_values(array_map(fn (CoverageNeed $need) => new Demand(
            $need->weekday->value,
            $need->start_minute,
            $need->end_minute,
            $need->skill_id,
            $need->min_people,
        ), $needs->all()));
    }

    /**
     * @return list<PlannedShift>
     */
    public static function shifts(Schedule $schedule): array
    {
        $shifts = Shift::query()->where('schedule_id', $schedule->id)->orderBy('date')->orderBy('start_minute')->get();

        return array_values(array_map(fn (Shift $shift) => self::planned($shift), $shifts->all()));
    }

    public static function planned(Shift $shift): PlannedShift
    {
        return new PlannedShift($shift->employee_id, $shift->date->dayOfWeekIso, $shift->start_minute, $shift->end_minute, $shift->break_minutes);
    }

    /**
     * @return list<TimeWindow>
     */
    private static function windows(Employee $employee, AvailabilityKind $kind): array
    {
        $windows = $employee->availabilities->filter(fn (Availability $availability) => $availability->kind === $kind);

        return array_values(array_map(fn (Availability $availability) => new TimeWindow(
            $availability->weekday->value,
            $availability->start_minute,
            $availability->end_minute,
        ), $windows->all()));
    }
}
