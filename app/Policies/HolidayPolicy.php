<?php

namespace App\Policies;

use App\Models\Holiday;
use App\Models\User;

class HolidayPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('time.view');
    }

    public function create(User $user): bool
    {
        return $user->can('time.manage');
    }

    public function delete(User $user, Holiday $holiday): bool
    {
        return $user->can('time.manage') && $user->company_id === $holiday->company_id;
    }
}
