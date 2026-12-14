<?php

namespace App\Policies;

use App\Models\Contract;
use App\Models\User;

class ContractPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('contracts.view');
    }

    public function view(User $user, Contract $contract): bool
    {
        return $user->can('contracts.view') && $user->company_id === $contract->company_id;
    }

    public function create(User $user): bool
    {
        return $user->can('contracts.manage');
    }

    public function update(User $user, Contract $contract): bool
    {
        return $user->can('contracts.manage') && $user->company_id === $contract->company_id;
    }

    public function recordSalaryChange(User $user, Contract $contract): bool
    {
        return $user->can('contracts.approve') && $user->company_id === $contract->company_id;
    }

    public function delete(User $user, Contract $contract): bool
    {
        // Contractual history must never be deleted through the UI.
        return false;
    }
}
