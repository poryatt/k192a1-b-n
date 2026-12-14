<?php

namespace App\Policies;

use App\Models\AttendancePunch;
use App\Models\User;

class AttendancePunchPolicy
{
    public function update(User $user, AttendancePunch $punch): bool
    {
        return $user->can('attendance.manage') && $user->company_id === $punch->company_id;
    }

    public function delete(User $user, AttendancePunch $punch): bool
    {
        // Pending rows stay in the audit trail; they are resolved, never deleted.
        return false;
    }
}
