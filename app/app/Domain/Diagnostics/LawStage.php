<?php

namespace App\Domain\Diagnostics;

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
