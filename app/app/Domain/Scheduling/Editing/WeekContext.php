<?php

namespace App\Domain\Scheduling\Editing;

use App\Domain\Companies\Models\Unit;
use App\Domain\Rules\Models\RuleSet;
use App\Domain\Scheduling\Compliance\Demand;
use App\Domain\Scheduling\Compliance\PlannedShift;
use App\Domain\Scheduling\Compliance\StaffMember;
use App\Domain\Scheduling\Compliance\WeekRules;
use App\Domain\Scheduling\Models\Schedule;
use Carbon\CarbonImmutable;

/**
 * Tudo que a edição precisa da semana, lido uma vez: turnos atuais (por pessoa-dia),
 * equipe, cobertura e regras. Permite simular várias mudanças sem voltar ao banco.
 */
final readonly class WeekContext
{
    /**
     * @param  list<StaffMember>  $staff
     * @param  list<Demand>  $demands
     * @param  array<string, array{start: int, end: int, break: int, source: string, pinned: bool}>  $shifts  "pessoa-dia" → turno
     * @param  array<int, string>  $activeNames  pessoas ativas da unidade (id → nome)
     */
    public function __construct(
        public Unit $unit,
        public CarbonImmutable $weekStart,
        public ?Schedule $schedule,
        public RuleSet $ruleSet,
        public WeekRules $rules,
        public BreakCalculator $breaks,
        public array $staff,
        public array $demands,
        public array $shifts,
        public array $activeNames,
    ) {}

    public static function key(int $employeeId, int $weekday): string
    {
        return $employeeId.'-'.$weekday;
    }

    /**
     * @return array{0: int, 1: int} [pessoa, dia]
     */
    public static function split(string $key): array
    {
        [$employeeId, $weekday] = explode('-', $key, 2);

        return [(int) $employeeId, (int) $weekday];
    }

    /**
     * Os turnos da semana com as mudanças aplicadas, no formato do validador.
     *
     * @param  array<string, array{start: int, end: int, break: int, source: string, pinned: bool}|null>  $changes
     * @return list<PlannedShift>
     */
    public function plannedWith(array $changes = []): array
    {
        $shifts = $this->shifts;

        foreach ($changes as $key => $value) {
            if ($value === null) {
                unset($shifts[$key]);
            } else {
                $shifts[$key] = $value;
            }
        }

        $planned = [];
        foreach ($shifts as $key => $shift) {
            [$employeeId, $weekday] = self::split($key);
            $planned[] = new PlannedShift($employeeId, $weekday, $shift['start'], $shift['end'], $shift['break']);
        }

        return $planned;
    }
}
