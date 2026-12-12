<?php

namespace App\Domain\Scheduling\Compliance;

/**
 * Uma regra quebrada (ou um aviso) para uma pessoa.
 *
 * amount é o tamanho do problema, na mesma unidade que o serviço de escalas usa para
 * penalizar: minutos, ou dias em weekly-rest-days. weekday é null nas regras da semana.
 * details guarda os horários que explicam o problema, para a mensagem em português.
 */
final readonly class Finding
{
    /**
     * @param  array<string, int>  $details
     */
    public function __construct(
        public ComplianceRule $rule,
        public int $employeeId,
        public ?int $weekday,
        public int $amount,
        public array $details = [],
    ) {}

    public function isBlocking(): bool
    {
        return $this->rule->isBlocking();
    }
}
