<?php

namespace App\Domain\Rules;

/**
 * O padrão do sistema, lido de config/jornada.php (a origem editável).
 */
final class DefaultRules
{
    /**
     * Só os campos que viram regra. Ordem estável, para comparar versões.
     *
     * @return array<string, mixed>
     */
    public static function fromConfig(): array
    {
        return [
            'current_stage' => (string) config('jornada.current_stage'),
            'stages' => config('jornada.stages'),
            'work_days_per_week' => (int) config('jornada.work_days_per_week'),
            'daily_overtime_max_minutes' => (int) config('jornada.daily_overtime_max_minutes'),
            'overtime_premium_percent' => (int) config('jornada.overtime_premium_percent'),
            'inter_shift_rest_minutes' => (int) config('jornada.inter_shift_rest_minutes'),
            'breaks' => config('jornada.breaks'),
        ];
    }

    public static function source(): string
    {
        return (string) config('jornada.source');
    }

    public static function reviewedAt(): ?string
    {
        $reviewed = config('jornada.reviewed_at');

        return is_string($reviewed) ? $reviewed : null;
    }
}
