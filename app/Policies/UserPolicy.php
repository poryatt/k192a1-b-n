<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.view');
    }

    public function create(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function deactivate(User $actor, User $target): bool
    {
        return $this->canManageTarget($actor, $target) && $target->isActive();
    }

    public function activate(User $actor, User $target): bool
    {
        return $this->canManageTarget($actor, $target) && ! $target->isActive();
    }

    private function canManageTarget(User $actor, User $target): bool
    {
        return $actor->can('users.manage')
            && $actor->company_id !== null
            && $actor->company_id === $target->company_id
            && $actor->id !== $target->id;
    }
}
