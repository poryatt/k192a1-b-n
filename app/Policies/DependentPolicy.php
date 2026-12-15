<?php

namespace App\Policies;

use App\Models\Dependent;
use App\Models\User;

class DependentPolicy
{
    public function view(User $user, Dependent $dependent): bool
    {
        return $user->can('employees.view') && $user->company_id === $dependent->company_id;
    }

    public function update(User $user, Dependent $dependent): bool
    {
        return $user->can('employees.manage') && $user->company_id === $dependent->company_id;
    }

    public function delete(User $user, Dependent $dependent): bool
    {
        return $user->can('employees.manage') && $user->company_id === $dependent->company_id;
    }
}
