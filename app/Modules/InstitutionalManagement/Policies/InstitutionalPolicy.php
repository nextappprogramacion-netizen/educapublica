<?php

namespace App\Modules\InstitutionalManagement\Policies;

use App\Models\User;

class InstitutionalPolicy
{
    /**
     * Determine whether the user can view institutional information.
     */
    public function view(User $user): bool
    {
        return $user->hasPermission('institution.view')
            || $user->hasPermission('institution.update')
            || $user->role === 'admin';
    }

    /**
     * Determine whether the user can update institutional details.
     */
    public function manageInstitution(User $user): bool
    {
        return $user->hasPermission('institution.update')
            || $user->role === 'admin';
    }

    /**
     * Determine whether the user can create a school year.
     */
    public function createYear(User $user): bool
    {
        return $user->hasPermission('school_year.create')
            || $user->role === 'admin';
    }

    /**
     * Determine whether the user can update, close, or archive a school year.
     */
    public function updateYear(User $user): bool
    {
        return $user->hasPermission('school_year.update')
            || $user->role === 'admin';
    }

    /**
     * Determine whether the user can create or update school years.
     */
    public function manageYears(User $user): bool
    {
        return $this->createYear($user) || $this->updateYear($user);
    }

    /**
     * Determine whether the user can activate a school year.
     */
    public function activateYear(User $user): bool
    {
        return $user->hasPermission('school_year.activate')
            || $user->role === 'admin';
    }

    /**
     * Determine whether the user can manage academic structure (levels, grades, classrooms, shifts).
     */
    public function manageStructure(User $user): bool
    {
        return $user->hasPermission('educational_structure.manage')
            || $user->role === 'admin';
    }

    /**
     * Determine whether the user can manage school calendars and events.
     */
    public function manageCalendar(User $user): bool
    {
        return $user->hasPermission('school_calendar.manage')
            || $user->role === 'admin';
    }
}
