<?php

namespace App\Domain\Companies\Enums;

enum MembershipRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Employee = 'employee';

    /**
     * Quem pode alterar a estrutura da empresa (unidades, regras, funcionários).
     */
    public function canManageCompany(): bool
    {
        return match ($this) {
            self::Owner, self::Manager => true,
            self::Employee => false,
        };
    }
}
