<?php

namespace App\Domain\Companies\Tenancy;

use RuntimeException;

/**
 * Lançada ao tentar gravar um registro de outra empresa enquanto uma empresa está ativa.
 */
final class CrossCompanyWrite extends RuntimeException
{
    public static function create(string $model, int $recordCompanyId, int $activeCompanyId): self
    {
        return new self("Tentativa de gravar {$model} da empresa {$recordCompanyId} com a empresa {$activeCompanyId} ativa.");
    }
}
