<?php

namespace App\Policies;

use App\Models\AllowanceType;
use App\Models\User;

class AllowanceTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('allowances.view');
    }

    public function create(User $user): bool
    {
        return $user->can('allowances.manage');
    }

    public function update(User $user, AllowanceType $allowanceType): bool
    {
        return $user->can('allowances.manage') && $user->company_id === $allowanceType->company_id;
    }

    public function delete(User $user, AllowanceType $allowanceType): bool
    {
        // Allowance definitions are referenced by historical contract values.
        return false;
    }
}
