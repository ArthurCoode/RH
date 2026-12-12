<?php

namespace App\Domain\Scheduling\Solver;

/**
 * Tradução dos códigos de restrição do serviço (ScheduleConstraintProvider.java)
 * para a tela do gestor.
 */
final class ConstraintLabels
{
    private const array LABELS = [
        'unavailable' => 'Turno em horário em que a pessoa não pode',
        'daily-maximum' => 'Jornada do dia acima do limite com hora extra',
        'weekly-rest-days' => 'Menos folgas na semana do que a regra exige',
        'rest-between-shifts' => 'Descanso entre um dia e o seguinte abaixo do mínimo',
    ];

    public static function for(string $code): string
    {
        return self::LABELS[$code] ?? 'Regra obrigatória ('.$code.')';
    }
}
