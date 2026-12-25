<?php

namespace App\Policies;

use App\Models\PayrollRun;
use App\Models\PayslipSnapshot;
use App\Models\User;

/**
 * Payslips are read-only evidence: there are deliberately no update or delete
 * abilities. Run-based abilities are authorized with
 * `[PayslipSnapshot::class, $run]`; run status is enforced by PayslipService.
 */
class PayslipPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->company_id !== null && $user->can('payslips.view');
    }

    public function generate(User $user, PayrollRun $run): bool
    {
        return $this->allows($user, (int) $run->company_id);
    }

    public function print(User $user, PayslipSnapshot $payslip): bool
    {
        return $this->allows($user, (int) $payslip->company_id);
    }

    public function printBatch(User $user, PayrollRun $run): bool
    {
        return $this->allows($user, (int) $run->company_id);
    }

    private function allows(User $user, int $companyId): bool
    {
        return $user->company_id !== null
            && (int) $user->company_id === $companyId
            && $user->can('payslips.view');
    }
}
