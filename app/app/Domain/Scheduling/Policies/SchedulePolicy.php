<?php

namespace App\Domain\Scheduling\Policies;

use App\Domain\Scheduling\Models\Schedule;
use App\Models\User;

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

    public function update(User $user, Schedule $schedule): bool
    {
        return $user->roleIn($schedule->company_id)?->canManageCompany() ?? false;
    }

    public function publish(User $user, Schedule $schedule): bool
    {
        return $user->roleIn($schedule->company_id)?->canManageCompany() ?? false;
    }
}
