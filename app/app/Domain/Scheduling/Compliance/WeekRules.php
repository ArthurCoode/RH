<?php

namespace App\Domain\Scheduling\Compliance;

use App\Domain\Rules\Models\RuleSet;

/**
 * Os números de jornada que o validador usa, vindos da versão de regras em vigor.
 * Nenhum número da lei fica escrito aqui.
 */
final readonly class WeekRules
{
    public function __construct(
        public int $weeklyMaxMinutes,
        public int $dailyNormalMaxMinutes,
        public int $dailyOvertimeMaxMinutes,
        public int $workDaysPerWeek,
        public int $interShiftRestMinutes,
    ) {}

    public static function fromRuleSet(RuleSet $ruleSet): self
    {
        $parameters = $ruleSet->parameters();

        return new self(
            $parameters->weeklyMaxMinutes,
            $parameters->dailyNormalMaxMinutes,
            $parameters->dailyOvertimeMaxMinutes,
            $parameters->workDaysPerWeek,
            $ruleSet->interShiftRestMinutes(),
        );
    }

    /** Jornada máxima do dia: normal + hora extra permitida. */
    public function dailyMaxMinutes(): int
    {
        return $this->dailyNormalMaxMinutes + $this->dailyOvertimeMaxMinutes;
    }
}
