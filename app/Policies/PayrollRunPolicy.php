<?php

namespace App\Policies;

use App\Models\PayrollRun;
use App\Models\User;

class PayrollRunPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->company_id !== null && $user->can('payroll.view');
    }

    public function view(User $user, PayrollRun $run): bool
    {
        return $this->sameCompany($user, $run) && $user->can('payroll.view');
    }

    public function create(User $user): bool
    {
        return $user->company_id !== null && $user->can('payroll.manage');
    }

    public function calculate(User $user, PayrollRun $run): bool
    {
        return $this->sameCompany($user, $run) && $user->can('payroll.manage');
    }

    public function review(User $user, PayrollRun $run): bool
    {
        return $this->sameCompany($user, $run) && $user->can('payroll.manage');
    }

    public function approve(User $user, PayrollRun $run): bool
    {
        return $this->sameCompany($user, $run) && $user->can('payroll.approve');
    }

    public function lock(User $user, PayrollRun $run): bool
    {
        return $this->sameCompany($user, $run) && $user->can('payroll.approve');
    }

    public function void(User $user, PayrollRun $run): bool
    {
        return $this->sameCompany($user, $run) && $user->can('payroll.manage');
    }

    public function supersede(User $user, PayrollRun $run): bool
    {
        return $this->sameCompany($user, $run) && $user->can('payroll.manage');
    }

    public function acknowledgeWarning(User $user, PayrollRun $run): bool
    {
        return $this->sameCompany($user, $run) && $user->can('payroll.manage');
    }

    public function delete(User $user, PayrollRun $run): bool
    {
        return false;
    }

    public function restore(User $user, PayrollRun $run): bool
    {
        return false;
    }

    public function forceDelete(User $user, PayrollRun $run): bool
    {
        return false;
    }

    private function sameCompany(User $user, PayrollRun $run): bool
    {
        return $user->company_id !== null
            && (int) $user->company_id === (int) $run->company_id;
    }
}
