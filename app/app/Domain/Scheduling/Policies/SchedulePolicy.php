<?php

namespace App\Domain\Scheduling\Policies;

use App\Domain\Scheduling\Models\Schedule;
use App\Models\User;

/**
 * Dono e gerente geram e veem escalas. O funcionário verá a própria escala na Fase 5.
 */
class SchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->roleInCurrentCompany()?->canManageCompany() ?? false;
    }

    public function create(User $user): bool
    {
        return $user->roleInCurrentCompany()?->canManageCompany() ?? false;
    }

    public function view(User $user, Schedule $schedule): bool
    {
        return $user->roleIn($schedule->company_id)?->canManageCompany() ?? false;
    }
}
