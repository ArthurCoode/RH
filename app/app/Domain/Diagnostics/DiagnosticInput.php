<?php

namespace App\Domain\Diagnostics;

/**
 * Dados informados pelo dono do negócio. Valores monetários em centavos (ADR 0004).
 */
final readonly class DiagnosticInput
{
    public const int MAX_EMPLOYEES = 1000;

    /** R$ 50.000,00: limite que mantém todas as contas dentro de inteiros de 64 bits. */
    public const int MAX_SALARY_CENTS = 5_000_000;

    public const int MAX_CHARGES_PERCENT = 150;

    /**
     * @param  list<CoverageBand>  $bands
     */
    public function __construct(
        public array $bands,
        public int $currentEmployees,
        public int $averageSalaryCents,
        public LawStage $stage,
        public int $chargesPercent,
    ) {
        if ($bands === []) {
            throw new InvalidDiagnosticInput('Informe pelo menos uma faixa de cobertura.');
        }

        foreach ($bands as $i => $band) {
            foreach (array_slice($bands, $i + 1) as $other) {
                if ($band->overlaps($other)) {
                    throw new InvalidDiagnosticInput("Há faixas sobrepostas na {$band->weekday->label()}.");
                }
            }
        }

        if ($currentEmployees < 0 || $currentEmployees > self::MAX_EMPLOYEES) {
            throw new InvalidDiagnosticInput('O número de funcionários deve ficar entre 0 e '.self::MAX_EMPLOYEES.'.');
        }

        if ($averageSalaryCents <= 0 || $averageSalaryCents > self::MAX_SALARY_CENTS) {
            throw new InvalidDiagnosticInput('Informe um salário médio entre R$ 0,01 e R$ 50.000,00.');
        }

        if ($chargesPercent < 0 || $chargesPercent > self::MAX_CHARGES_PERCENT) {
            throw new InvalidDiagnosticInput('Os encargos devem ficar entre 0% e '.self::MAX_CHARGES_PERCENT.'%.');
        }
    }
}
