<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('employees.view');
    }

    public function view(User $user, Employee $employee): bool
    {
        return $user->can('employees.view') && $user->company_id === $employee->company_id;
    }

    public function create(User $user): bool
    {
        return $user->can('employees.manage');
    }

    public function update(User $user, Employee $employee): bool
    {
        return $user->can('employees.manage') && $user->company_id === $employee->company_id;
    }

    public function delete(User $user, Employee $employee): bool
    {
        // Financial/legal history must never be deleted through the UI.
        return false;
    }
}
