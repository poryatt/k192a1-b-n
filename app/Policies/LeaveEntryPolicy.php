<?php

namespace App\Policies;

use App\Models\LeaveEntry;
use App\Models\User;

class LeaveEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('leave.view');
    }

    public function create(User $user): bool
    {
        return $user->company_id !== null && $user->can('leave.manage');
    }

    public function update(User $user, LeaveEntry $entry): bool
    {
        return $user->can('leave.manage') && $user->company_id === $entry->company_id;
    }

    public function approve(User $user, LeaveEntry $entry): bool
    {
        return $user->can('leave.approve') && $user->company_id === $entry->company_id;
    }

    public function reject(User $user, LeaveEntry $entry): bool
    {
        return $user->can('leave.approve') && $user->company_id === $entry->company_id;
    }

    public function cancel(User $user, LeaveEntry $entry): bool
    {
        return $user->can('leave.manage') && $user->company_id === $entry->company_id;
    }
}
