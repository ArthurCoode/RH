<?php

namespace App\Domain\Scheduling\Editing;

use App\Domain\Rules\Models\RuleSet;

/**
 * Intervalo obrigatório de um turno digitado pelo gestor (início e fim), pelas regras em
 * vigor. Mesma conta do serviço para o "turno do dia inteiro": o intervalo depende do
 * trabalho, e o trabalho é o turno menos o intervalo.
 */
final readonly class BreakCalculator
{
    /**
     * @param  list<array{above_minutes: int, break_minutes: int}>  $breaks
     */
    public function __construct(private array $breaks) {}

    public static function for(RuleSet $ruleSet): self
    {
        return new self($ruleSet->breaks());
    }

    public function breakForSpan(int $spanMinutes): int
    {
        return $this->breakForWork($spanMinutes - $this->breakForWork($spanMinutes));
    }

    /** O maior intervalo cuja regra se aplica ("acima de X minutos de trabalho"). */
    public function breakForWork(int $workMinutes): int
    {
        $pause = 0;
        $above = -1;

        foreach ($this->breaks as $rule) {
            if ($workMinutes > $rule['above_minutes'] && $rule['above_minutes'] > $above) {
                $above = $rule['above_minutes'];
                $pause = $rule['break_minutes'];
            }
        }

        return $pause;
    }
}
