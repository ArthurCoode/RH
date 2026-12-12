<?php

namespace App\Domain\Scheduling\Editing;

use App\Domain\Scheduling\Compliance\ComplianceReport;
use App\Domain\Scheduling\Compliance\Finding;

/**
 * O que a mudança faria, antes de gravar: os turnos que mudam e o que ela quebra a mais.
 */
final readonly class EditPreview
{
    /**
     * @param  array<string, array{start: int, end: int, break: int, source: string, pinned: bool}|null>  $changes  pessoa-dia → turno novo (null: folga)
     * @param  array<string, array{start: int, end: int, break: int, source: string, pinned: bool}|null>  $previous  pessoa-dia → como era antes
     */
    public function __construct(
        public array $changes,
        public array $previous,
        public ComplianceReport $before,
        public ComplianceReport $after,
        public ?int $swappedWith = null,
    ) {}

    /**
     * Regras obrigatórias que a mudança quebra (ou piora).
     *
     * @return list<Finding>
     */
    public function newViolations(): array
    {
        return self::newer($this->after->violations, $this->before->violations);
    }

    /**
     * Avisos novos (hora extra, preferência). "Horas sem turno" fica de fora: muda a cada
     * ajuste e não ajuda a decidir.
     *
     * @return list<Finding>
     */
    public function newWarnings(): array
    {
        return array_values(array_filter(
            self::newer($this->after->warnings, $this->before->warnings),
            fn (Finding $finding) => $finding->rule->value !== 'unused-contract-hours',
        ));
    }

    public function breaksRules(): bool
    {
        return $this->newViolations() !== [];
    }

    /**
     * @param  list<Finding>  $after
     * @param  list<Finding>  $before
     * @return list<Finding>
     */
    private static function newer(array $after, array $before): array
    {
        $previous = [];
        foreach ($before as $finding) {
            $previous[self::key($finding)] = $finding->amount;
        }

        return array_values(array_filter(
            $after,
            fn (Finding $finding) => $finding->amount > ($previous[self::key($finding)] ?? 0),
        ));
    }

    private static function key(Finding $finding): string
    {
        return $finding->rule->value.'|'.$finding->employeeId.'|'.($finding->weekday ?? 'week');
    }
}
