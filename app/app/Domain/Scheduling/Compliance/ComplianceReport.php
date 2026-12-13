<?php

namespace App\Domain\Scheduling\Compliance;

final readonly class ComplianceReport
{
    /**
     * @param  list<Finding>  $violations
     * @param  list<Finding>  $warnings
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
