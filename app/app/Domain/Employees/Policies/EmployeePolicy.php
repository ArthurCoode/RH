<?php

namespace App\Domain\Employees\Policies;

use App\Domain\Employees\Models\Employee;
use App\Models\User;

/**
 * Dono e gerente cadastram e veem a equipe (inclui salário).
 * O funcionário verá só a própria escala, a partir da Fase 5.
 */
class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->roleInCurrentCompany()?->canManageCompany() ?? false;
    }

    public function create(User $user): bool
    {
        return $user->roleInCurrentCompany()?->canManageCompany() ?? false;
    }

    public function update(User $user, Employee $employee): bool
    {
        return $user->roleIn($employee->company_id)?->canManageCompany() ?? false;
    }
}
