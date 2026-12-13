<?php

namespace App\Domain\Employees\Enums;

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
