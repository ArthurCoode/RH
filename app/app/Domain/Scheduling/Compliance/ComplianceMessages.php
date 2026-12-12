<?php

namespace App\Domain\Scheduling\Compliance;

use App\Domain\Diagnostics\Weekday;
use App\Support\BrazilianFormat;

/**
 * Transforma o relatório em frases para o gestor, com o nome da pessoa, o motivo e
 * os números: "A Ana sai às 22:00 de segunda e entraria às 07:00 de terça: são 9 h
 * de descanso, o mínimo é 11 h."
 */
final readonly class ComplianceMessages
{
    /**
     * @param  array<int, string>  $names  id da pessoa → nome
     * @param  array<int, string>  $skillNames  id da competência → nome
     */
    public function __construct(
        private array $names,
        private array $skillNames = [],
    ) {}

    public function finding(Finding $finding): string
    {
        $who = $this->names[$finding->employeeId] ?? 'Pessoa removida';
        $day = $finding->weekday !== null ? $this->day($finding->weekday) : '';
        $details = $finding->details;
        $time = fn (string $key) => BrazilianFormat::minutesToTime($details[$key] ?? 0);
        $duration = fn (int $minutes) => BrazilianFormat::duration($minutes);

        return match ($finding->rule) {
            ComplianceRule::Unavailable => "{$who}, {$day}: trabalha das {$time('start')} às {$time('end')}, mas não pode das {$time('windowStart')} às {$time('windowEnd')}.",
            ComplianceRule::DailyMaximum => "{$who}, {$day}: {$duration($details['work'] ?? 0)} de trabalho; o máximo com hora extra é {$duration($details['limit'] ?? 0)}.",
            ComplianceRule::WeeklyRestDays => "{$who} trabalha ".($details['days'] ?? 0).' dias na semana; o máximo é '.($details['limit'] ?? 0).' ('.(7 - ($details['limit'] ?? 0)).' folgas).',
            ComplianceRule::RestBetweenShifts => "{$who} sai às {$time('previousEnd')} de ".$this->day(($finding->weekday ?? 2) - 1)
                ." e entraria às {$time('nextStart')} de {$day}: são {$duration($details['rest'] ?? 0)} de descanso, o mínimo é {$duration($details['limit'] ?? 0)}.",
            ComplianceRule::RestAfterPreviousWeek => "{$who} saiu às {$time('previousEnd')} do domingo anterior e entraria às {$time('nextStart')} de segunda: são {$duration($details['rest'] ?? 0)} de descanso, o mínimo é {$duration($details['limit'] ?? 0)}.",
            ComplianceRule::WeeklyOvertime => "{$who}: {$duration($finding->amount)} de hora extra na semana.",
            ComplianceRule::DailyOvertime => "{$who}, {$day}: {$duration($finding->amount)} de hora extra.",
            ComplianceRule::OutsidePreferredHours => "{$who}, {$day}: {$duration($finding->amount)} fora do horário preferido.",
            ComplianceRule::UnusedContractHours => "{$who}: {$duration($finding->amount)} do contrato sem turno.",
        };
    }

    public function gap(CoverageGap $gap): string
    {
        $who = $gap->missing === 1 ? '1 pessoa' : "{$gap->missing} pessoas";
        $skill = $gap->skillId !== null ? ' com '.($this->skillNames[$gap->skillId] ?? 'a competência exigida') : '';

        return Weekday::from($gap->weekday)->label().', das '
            .BrazilianFormat::minutesToTime($gap->start).' às '.BrazilianFormat::minutesToTime($gap->end)
            .": faltou {$who}{$skill}.";
    }

    private function day(int $weekday): string
    {
        return mb_strtolower(Weekday::from($weekday)->label());
    }
}
