<?php

namespace App\Modules\AcademicStructure\Policies;

use App\Models\User;

class AcademicPolicy
{
    /**
     * Determine whether the user can view academic structure.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('academic.view');
    }

    /**
     * Determine whether the user can manage academic structure.
     */
    public function manage(User $user): bool
    {
        return $user->hasPermission('academic.manage');
    }
}
