<?php

namespace App\Domain\Scheduling\Solver;

use RuntimeException;

/**
 * O serviço de escalas não pôde ser usado. A mensagem é para o gestor.
 */
final class SolverUnavailable extends RuntimeException
{
    public static function notConfigured(): self
    {
        return new self('O gerador de escalas ainda não foi configurado neste ambiente.');
    }

    public static function unreachable(): self
    {
        return new self('O gerador de escalas não respondeu. Tente de novo em alguns minutos.');
    }

    /** 404 em /solve: o endereço aponta para outro programa, não para o serviço de escalas. */
    public static function wrongAddress(): self
    {
        return new self('O endereço configurado para o gerador de escalas não é o do serviço de escalas. Confira SOLVER_URL.');
    }

    public static function rejected(int $status): self
    {
        return new self("O gerador de escalas recusou o pedido (código {$status}). Confira o horário e a equipe e tente de novo.");
    }
}
