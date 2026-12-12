<?php

namespace App\Domain\Diagnostics;

/**
 * Etapa da redução de jornada (EC 141/2026): 42h na vigência, depois 40h.
 */
enum LawStage: string
{
    case FortyTwoHours = '42h';
    case FortyHours = '40h';

    public function label(): string
    {
        return match ($this) {
            self::FortyTwoHours => '42 horas semanais (vigência)',
            self::FortyHours => '40 horas semanais (etapa final)',
        };
    }
}
