<?php

namespace App\Domain\Scheduling\Solver;

use App\Domain\Scheduling\Compliance\ComplianceRule;

final class ConstraintLabels
{
    public static function for(string $code): string
    {
        return ComplianceRule::tryFrom($code)?->label() ?? 'Regra obrigatória ('.$code.')';
    }
}
