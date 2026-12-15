<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function view(User $user, Document $document): bool
    {
        return $user->can('employees.view') && $user->company_id === $document->company_id;
    }

    public function create(User $user): bool
    {
        return $user->can('employees.manage');
    }

    public function delete(User $user, Document $document): bool
    {
        // Uploaded evidence is retained; there is no document deletion path.
        return false;
    }
}
