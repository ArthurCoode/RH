<?php

namespace App\Domain\Diagnostics;

/**
 * Parâmetros legais usados no cálculo. Vêm da configuração (config/jornada.php),
 * nunca de números escritos no código do cálculo.
 */
final readonly class DiagnosticParameters
{
    /** Semanas por mês = 52/12, simplificado para 13/3. */
    public const int WEEKS_PER_MONTH_NUMERATOR = 13;

    public const int WEEKS_PER_MONTH_DENOMINATOR = 3;

    public function __construct(
        public int $weeklyMaxMinutes,
        public int $dailyNormalMaxMinutes,
        public int $workDaysPerWeek,
        public int $dailyOvertimeMaxMinutes,
        public int $overtimePremiumPercent,
    ) {}

    public static function forStage(LawStage $stage): self
    {
        $stageConfig = config("jornada.stages.{$stage->value}");

        return new self(
            weeklyMaxMinutes: (int) $stageConfig['weekly_max_minutes'],
            dailyNormalMaxMinutes: (int) $stageConfig['daily_normal_max_minutes'],
            workDaysPerWeek: (int) config('jornada.work_days_per_week'),
            dailyOvertimeMaxMinutes: (int) config('jornada.daily_overtime_max_minutes'),
            overtimePremiumPercent: (int) config('jornada.overtime_premium_percent'),
        );
    }

    /**
     * Divisor mensal de horas (em minutos): jornada semanal × 5 (ex.: 42h → 210h).
     */
    public function monthlyDivisorMinutes(): int
    {
        return $this->weeklyMaxMinutes * 5;
    }
}
