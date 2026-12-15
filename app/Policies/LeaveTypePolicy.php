<?php

namespace App\Policies;

use App\Models\User;

class LeaveTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('leave.view');
    }

    public function create(User $user): bool
    {
        return $user->company_id !== null && $user->can('leave.manage');
    }
}
