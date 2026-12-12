<?php

namespace App\Domain\Diagnostics;

enum InfeasibilityReason: string
{
    case NoEmployees = 'no_employees';
    case PeakExceedsTeam = 'peak_exceeds_team';
    case ExceedsDailyOvertimeLimit = 'exceeds_daily_overtime_limit';

    public function message(): string
    {
        return match ($this) {
            self::NoEmployees => 'Sem funcionários atuais, só contratando.',
            self::PeakExceedsTeam => 'Faltam pessoas para os horários de pico de cada dia. Nem hora extra nem cortar horário resolvem isso.',
            self::ExceedsDailyOvertimeLimit => 'Seria preciso passar do limite de 2 horas extras por dia por pessoa.',
        };
    }
}
