<?php

namespace App\Domain\Employees\Policies;

use App\Domain\Employees\Models\Employee;
use App\Models\User;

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
