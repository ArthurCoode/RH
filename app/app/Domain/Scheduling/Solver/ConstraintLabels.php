<?php

namespace App\Domain\Scheduling\Solver;

use App\Domain\Scheduling\Compliance\ComplianceRule;

/**
 * Tradução dos códigos de restrição do serviço (ScheduleConstraintProvider.java)
 * para a tela do gestor.
 */
final class ConstraintLabels
{
    public static function for(string $code): string
    {
        return ComplianceRule::tryFrom($code)?->label() ?? 'Regra obrigatória ('.$code.')';
    }
}
