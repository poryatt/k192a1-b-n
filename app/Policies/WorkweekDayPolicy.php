<?php

namespace App\Policies;

use App\Models\User;

class WorkweekDayPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('time.view');
    }

    public function update(User $user): bool
    {
        return $user->can('time.manage');
    }
}
