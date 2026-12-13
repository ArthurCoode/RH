<?php

namespace App\Domain\Scheduling\Compliance;

use App\Domain\Rules\Models\RuleSet;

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

    public function dailyMaxMinutes(): int
    {
        return $this->dailyNormalMaxMinutes + $this->dailyOvertimeMaxMinutes;
    }
}
