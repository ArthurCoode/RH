<?php

namespace App\Domain\Scheduling\Compliance;

/**
 * Uma pessoa da equipe, do jeito que o validador precisa: só ids e números.
 */
final readonly class StaffMember
{
    /**
     * @param  list<int>  $skillIds
     * @param  list<TimeWindow>  $unavailable
     * @param  list<TimeWindow>  $preferred
     * @param  int|null  $previousSundayEnd  a que horas saiu no domingo da semana anterior (null: folgou)
     */
    public function __construct(
        public int $id,
        public int $contractWeeklyMinutes,
        public array $skillIds = [],
        public array $unavailable = [],
        public array $preferred = [],
        public ?int $previousSundayEnd = null,
    ) {}

    public function hasSkill(?int $skillId): bool
    {
        return $skillId === null || in_array($skillId, $this->skillIds, true);
    }

    /** Horas que o contrato cobre sem hora extra: o menor entre o contrato e o limite legal. */
    public function baseWeeklyMinutes(WeekRules $rules): int
    {
        return min($this->contractWeeklyMinutes, $rules->weeklyMaxMinutes);
    }

    /** Minutos do turno que caem em horários marcados como "não pode". */
    public function unavailableMinutes(PlannedShift $shift): int
    {
        $minutes = 0;

        foreach ($this->unavailable as $window) {
            if ($window->weekday === $shift->weekday) {
                $minutes += $window->overlapMinutes($shift->start, $shift->end);
            }
        }

        return $minutes;
    }

    /** A primeira janela "não pode" que bate no turno (para explicar o aviso). */
    public function firstUnavailableWindow(PlannedShift $shift): ?TimeWindow
    {
        foreach ($this->unavailable as $window) {
            if ($window->weekday === $shift->weekday && $window->overlapMinutes($shift->start, $shift->end) > 0) {
                return $window;
            }
        }

        return null;
    }

    /**
     * Minutos do turno fora do horário preferido. Só vale nos dias em que a pessoa
     * marcou alguma preferência; nos outros, qualquer horário serve.
     */
    public function minutesOutsidePreferred(PlannedShift $shift): int
    {
        $sameDay = array_filter($this->preferred, fn (TimeWindow $window) => $window->weekday === $shift->weekday);

        if ($sameDay === []) {
            return 0;
        }

        $inside = array_sum(array_map(fn (TimeWindow $window) => $window->overlapMinutes($shift->start, $shift->end), $sameDay));

        return max(0, $shift->spanMinutes() - $inside);
    }
}
