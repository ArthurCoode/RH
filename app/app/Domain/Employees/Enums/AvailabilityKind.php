<?php

namespace App\Domain\Employees\Enums;

/**
 * "Não pode" é regra dura para o gerador (Fase 3); "prefere" é só um desejo.
 */
enum AvailabilityKind: string
{
    case Unavailable = 'unavailable';
    case Preferred = 'preferred';

    public function label(): string
    {
        return match ($this) {
            self::Unavailable => 'Não pode',
            self::Preferred => 'Prefere',
        };
    }
}
