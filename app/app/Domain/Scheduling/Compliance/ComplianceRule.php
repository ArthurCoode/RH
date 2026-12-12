<?php

namespace App\Domain\Scheduling\Compliance;

/**
 * As regras que o validador confere. Os códigos são os mesmos do serviço de escalas
 * (ScheduleConstraintProvider.java), para os dois lados falarem a mesma língua.
 */
enum ComplianceRule: string
{
    // Obrigatórias: impedem publicar.
    case Unavailable = 'unavailable';
    case DailyMaximum = 'daily-maximum';
    case WeeklyRestDays = 'weekly-rest-days';
    case RestBetweenShifts = 'rest-between-shifts';
    case RestAfterPreviousWeek = 'rest-after-previous-week';

    // Avisos: o gestor decide.
    case WeeklyOvertime = 'weekly-overtime';
    case DailyOvertime = 'daily-overtime';
    case OutsidePreferredHours = 'outside-preferred-hours';
    case UnusedContractHours = 'unused-contract-hours';

    public function isBlocking(): bool
    {
        return match ($this) {
            self::Unavailable, self::DailyMaximum, self::WeeklyRestDays, self::RestBetweenShifts, self::RestAfterPreviousWeek => true,
            default => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Unavailable => 'Turno em horário em que a pessoa não pode',
            self::DailyMaximum => 'Jornada do dia acima do limite com hora extra',
            self::WeeklyRestDays => 'Menos folgas na semana do que a regra exige',
            self::RestBetweenShifts => 'Descanso entre um dia e o seguinte abaixo do mínimo',
            self::RestAfterPreviousWeek => 'Descanso desde o domingo da semana anterior abaixo do mínimo',
            self::WeeklyOvertime => 'Hora extra na semana',
            self::DailyOvertime => 'Hora extra no dia',
            self::OutsidePreferredHours => 'Fora do horário preferido',
            self::UnusedContractHours => 'Horas do contrato sem turno',
        };
    }
}
