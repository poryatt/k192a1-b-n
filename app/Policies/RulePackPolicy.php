<?php

namespace App\Policies;

use App\Models\RulePack;
use App\Models\User;

class RulePackPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->company_id !== null && $user->can('rules.view');
    }

    public function view(User $user, RulePack $rulePack): bool
    {
        return $user->company_id !== null
            && $user->can('rules.view')
            && ($rulePack->company_id === null || (int) $rulePack->company_id === (int) $user->company_id);
    }

    public function create(User $user): bool
    {
        return $user->company_id !== null && $user->can('rules.manage');
    }

    public function update(User $user, RulePack $rulePack): bool
    {
        return $this->canManageOwnDraft($user, $rulePack) && $user->can('rules.manage');
    }

    public function delete(User $user, RulePack $rulePack): bool
    {
        return $this->canManageOwnDraft($user, $rulePack) && $user->can('rules.manage');
    }

    public function approve(User $user, RulePack $rulePack): bool
    {
        return $this->canManageOwnDraft($user, $rulePack) && $user->can('rules.approve');
    }

    private function canManageOwnDraft(User $user, RulePack $rulePack): bool
    {
        return $user->company_id !== null
            && $rulePack->company_id !== null
            && (int) $rulePack->company_id === (int) $user->company_id
            && $rulePack->status === 'draft';
    }
}
