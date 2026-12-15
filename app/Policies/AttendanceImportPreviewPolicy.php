<?php

namespace App\Policies;

use App\Models\AttendanceImportPreview;
use App\Models\User;

class AttendanceImportPreviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('attendance.view');
    }

    public function view(User $user, AttendanceImportPreview $preview): bool
    {
        return $user->can('attendance.view') && $user->company_id === $preview->company_id;
    }

    public function create(User $user): bool
    {
        return $user->can('attendance.manage');
    }

    public function commit(User $user, AttendanceImportPreview $preview): bool
    {
        return $user->can('attendance.manage') && $user->company_id === $preview->company_id;
    }

    public function delete(User $user, AttendanceImportPreview $preview): bool
    {
        // Previews are removed only by commit or expiry cleanup.
        return false;
    }
}
