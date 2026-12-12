<?php

namespace App\Domain\Employees\Actions;

use App\Domain\Diagnostics\Weekday;
use App\Domain\Employees\Enums\AvailabilityKind;
use App\Domain\Employees\InvalidAvailability;
use App\Domain\Employees\Models\Availability;
use App\Domain\Employees\Models\Employee;
use Illuminate\Support\Facades\DB;

/**
 * "Não pode" / "prefere" em um ou mais dias, num período ou no dia todo.
 * Períodos do mesmo dia não podem se sobrepor: evita "não pode" e "prefere"
 * ao mesmo tempo, que o gerador não saberia interpretar.
 */
final class AddAvailability
{
    public const int MAX_PER_EMPLOYEE = 40;

    /**
     * @param  list<Weekday>  $days
     *
     * @throws InvalidAvailability
     */
    public function handle(Employee $employee, AvailabilityKind $kind, array $days, int $startMinute, int $endMinute): void
    {
        if ($days === []) {
            throw new InvalidAvailability('Escolha pelo menos um dia.');
        }

        if ($startMinute < 0 || $endMinute > 1440 || $startMinute >= $endMinute) {
            throw new InvalidAvailability('O fim do período precisa ser depois do início, no mesmo dia.');
        }

        DB::transaction(function () use ($employee, $kind, $days, $startMinute, $endMinute): void {
            $existing = $employee->availabilities()->lockForUpdate()->get();

            if ($existing->count() + count($days) > self::MAX_PER_EMPLOYEE) {
                throw new InvalidAvailability('Limite de '.self::MAX_PER_EMPLOYEE.' períodos por pessoa. Junte ou remova alguns.');
            }

            foreach ($days as $day) {
                $clash = $existing->first(fn (Availability $item) => $item->weekday === $day
                    && $item->start_minute < $endMinute
                    && $startMinute < $item->end_minute);

                if ($clash !== null) {
                    throw new InvalidAvailability("{$day->label()} já tem \"{$clash->kind->label()}\" {$clash->periodLabel()}. Remova antes de marcar outro período nesse horário.");
                }
            }

            foreach ($days as $day) {
                $employee->availabilities()->create([
                    'weekday' => $day,
                    'start_minute' => $startMinute,
                    'end_minute' => $endMinute,
                    'kind' => $kind,
                ]);
            }
        });
    }
}
