<?php

namespace App\Domain\Scheduling\Compliance;

use App\Domain\Coverage\Models\CoverageNeed;
use App\Domain\Employees\Enums\AvailabilityKind;
use App\Domain\Employees\Models\Availability;
use App\Domain\Employees\Models\Employee;
use App\Domain\Scheduling\Models\Schedule;
use App\Domain\Scheduling\Models\Shift;

/**
 * Lê do banco a equipe, a cobertura e os turnos de uma unidade, no formato do validador.
 * O pedido ao serviço de escalas (SolverProblem) usa a mesma leitura: os dois lados
 * enxergam exatamente a mesma equipe e a mesma cobertura.
 */
final class UnitInputs
{
    /**
     * Pessoas ativas da unidade, por id.
     *
     * @return list<StaffMember>
     */
    public static function staff(int $unitId): array
    {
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
        ), $employees->all()));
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

        return array_values(array_map(fn (Shift $shift) => new PlannedShift(
            $shift->employee_id,
            $shift->date->dayOfWeekIso,
            $shift->start_minute,
            $shift->end_minute,
            $shift->break_minutes,
        ), $shifts->all()));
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
