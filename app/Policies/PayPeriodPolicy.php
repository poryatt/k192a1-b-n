<?php

namespace App\Policies;

use App\Models\PayPeriod;
use App\Models\User;

class PayPeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('attendance.view');
    }

    public function view(User $user, PayPeriod $period): bool
    {
        return $user->can('attendance.view') && $user->company_id === $period->company_id;
    }

    public function create(User $user): bool
    {
        return $user->can('attendance.manage');
    }

    public function close(User $user, PayPeriod $period): bool
    {
        return $user->can('attendance.manage') && $user->company_id === $period->company_id;
    }

    public function reopen(User $user, PayPeriod $period): bool
    {
        return $user->can('attendance.manage') && $user->company_id === $period->company_id;
    }

    public function delete(User $user, PayPeriod $period): bool
    {
        // Payroll periods keep attendance/audit history; no delete path.
        return false;
    }
}
