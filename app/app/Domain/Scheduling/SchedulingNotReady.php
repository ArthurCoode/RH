<?php

namespace App\Domain\Scheduling;

use RuntimeException;

/**
 * Falta algo para gerar a escala. A mensagem é para o gestor.
 */
final class SchedulingNotReady extends RuntimeException
{
    public static function noCoverage(): self
    {
        return new self('Informe o horário e a cobertura da unidade antes de gerar a escala.');
    }

    public static function noEmployees(): self
    {
        return new self('Cadastre pelo menos uma pessoa ativa nesta unidade antes de gerar a escala.');
    }

    public static function alreadyRunning(): self
    {
        return new self('A escala desta semana já está sendo montada.');
    }
}
