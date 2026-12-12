<?php

namespace App\Domain\Companies\Policies;

use App\Domain\Companies\Models\Unit;
use App\Models\User;

class UnitPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Unit $unit): bool
    {
        return $user->roleIn($unit->company_id) !== null;
    }

    public function create(User $user): bool
    {
        return $user->roleInCurrentCompany()?->canManageCompany() ?? false;
    }

    public function update(User $user, Unit $unit): bool
    {
        return $user->roleIn($unit->company_id)?->canManageCompany() ?? false;
    }
}
