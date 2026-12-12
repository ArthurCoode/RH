<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Divisões inteiras com arredondamento explícito (ADR 0004).
 * Só aceita números não negativos: é o único caso de que o domínio precisa.
 */
final class IntMath
{
    public static function ceilDiv(int $dividend, int $divisor): int
    {
        self::guard($dividend, $divisor);

        return intdiv($dividend + $divisor - 1, $divisor);
    }

    public static function roundDiv(int $dividend, int $divisor): int
    {
        self::guard($dividend, $divisor);

        return intdiv(2 * $dividend + $divisor, 2 * $divisor);
    }

    private static function guard(int $dividend, int $divisor): void
    {
        if ($dividend < 0 || $divisor <= 0) {
            throw new InvalidArgumentException("Divisão inválida: {$dividend} / {$divisor}.");
        }
    }
}
