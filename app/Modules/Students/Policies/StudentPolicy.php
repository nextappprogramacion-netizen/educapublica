<?php

namespace App\Modules\Students\Policies;

use App\Models\User;
use App\Modules\Students\Models\Student;

class StudentPolicy
{
    /**
     * Determine whether the user can view any students.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('students.view');
    }

    /**
     * Determine whether the user can view the student.
     */
    public function view(User $user, Student $student): bool
    {
        return $user->hasPermission('students.view');
    }

    /**
     * Determine whether the user can create students.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('students.create');
    }

    /**
     * Determine whether the user can update the student.
     */
    public function update(User $user, Student $student): bool
    {
        return $user->hasPermission('students.update');
    }

    /**
     * Determine whether the user can change student status.
     */
    public function changeStatus(User $user, Student $student): bool
    {
        return $user->hasPermission('students.change_status');
    }

    /**
     * Determine whether the user can assign classroom/enrollment.
     */
    public function assignClassroom(User $user, Student $student): bool
    {
        return $user->hasPermission('students.update');
    }

    /**
     * Determine whether the user can import students.
     */
    public function import(User $user): bool
    {
        return $user->hasPermission('students.import');
    }

    /**
     * Determine whether the user can export students.
     */
    public function export(User $user): bool
    {
        return $user->hasPermission('students.export');
    }
}
