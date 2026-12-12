<?php

namespace App\Domain\Scheduling\Compliance;

/**
 * Resultado da conferência de uma semana: regras quebradas, avisos e onde falta gente.
 */
final readonly class ComplianceReport
{
    /**
     * @param  list<Finding>  $violations  regras obrigatórias quebradas (impedem publicar)
     * @param  list<Finding>  $warnings  avisos que não bloqueiam
     * @param  list<CoverageGap>  $gaps
     */
    public function __construct(
        public array $violations,
        public array $warnings,
        public array $gaps,
    ) {}

    public function hasViolations(): bool
    {
        return $this->violations !== [];
    }

    public function isClean(): bool
    {
        return $this->violations === [] && $this->gaps === [];
    }

    /**
     * Regras quebradas de uma pessoa num dia (ou na semana, com weekday null).
     *
     * @return list<Finding>
     */
    public function violationsFor(int $employeeId, ?int $weekday = null): array
    {
        return array_values(array_filter(
            $this->violations,
            fn (Finding $finding) => $finding->employeeId === $employeeId && ($weekday === null || $finding->weekday === $weekday),
        ));
    }
}
