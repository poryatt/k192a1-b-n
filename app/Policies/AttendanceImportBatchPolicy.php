<?php

namespace App\Policies;

use App\Models\AttendanceImportBatch;
use App\Models\User;

class AttendanceImportBatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('attendance.view');
    }

    public function view(User $user, AttendanceImportBatch $batch): bool
    {
        return $user->can('attendance.view') && $user->company_id === $batch->company_id;
    }

    public function create(User $user): bool
    {
        return $user->can('attendance.manage');
    }

    public function void(User $user, AttendanceImportBatch $batch): bool
    {
        return $user->can('attendance.manage') && $user->company_id === $batch->company_id;
    }

    public function delete(User $user, AttendanceImportBatch $batch): bool
    {
        // Import batches are part of the attendance audit trail.
        return false;
    }
}
