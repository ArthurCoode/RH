<?php

namespace App\Domain\Companies\Tenancy;

use RuntimeException;

/**
 * Lançada quando um dado de empresa é acessado sem empresa ativa.
 * Falha fechada (ADR 0003): melhor quebrar do que devolver dados de todas as empresas.
 */
final class MissingCompanyContext extends RuntimeException
{
    public static function create(): self
    {
        return new self('Nenhuma empresa ativa: ative uma com CurrentCompany::set() antes de acessar dados de empresa.');
    }
}
