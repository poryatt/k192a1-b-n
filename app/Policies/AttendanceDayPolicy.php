<?php

namespace App\Policies;

use App\Models\AttendanceDay;
use App\Models\User;

class AttendanceDayPolicy
{
    public function view(User $user, AttendanceDay $day): bool
    {
        return $user->can('attendance.view') && $user->company_id === $day->company_id;
    }

    public function correct(User $user, AttendanceDay $day): bool
    {
        return $user->can('attendance.manage') && $user->company_id === $day->company_id;
    }

    public function delete(User $user, AttendanceDay $day): bool
    {
        // Derived days are rebuilt, never deleted from a user-facing action.
        return false;
    }
}
