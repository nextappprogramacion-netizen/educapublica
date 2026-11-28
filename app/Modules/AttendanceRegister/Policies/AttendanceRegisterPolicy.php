<?php

namespace App\Modules\AttendanceRegister\Policies;

use App\Models\User;

class AttendanceRegisterPolicy
{
    public function view(User $user): bool
    {
        return $this->isAdmin($user)
            || $user->hasPermission('attendance_register.view')
            || $user->hasPermission('attendance_register.view_all')
            || $user->hasPermission('attendance.view');
    }

    public function viewStudent(User $user): bool
    {
        return $this->view($user)
            || $user->hasPermission('attendance_register.view_student');
    }

    public function viewHistory(User $user): bool
    {
        return $this->view($user)
            || $user->hasPermission('attendance_register.view_history')
            || $user->hasPermission('attendance.history');
    }

    public function viewIncidents(User $user): bool
    {
        return $this->view($user)
            || $user->hasPermission('attendance_register.view_incidents')
            || $user->hasPermission('attendance_register.manage_incidents');
    }

    public function manageIncidents(User $user): bool
    {
        return $this->isAdmin($user)
            || $user->hasPermission('attendance_register.manage_incidents');
    }

    public function createJustification(User $user): bool
    {
        return $this->isAdmin($user)
            || $user->hasPermission('attendance_register.create_justification');
    }

    public function approveJustification(User $user): bool
    {
        return $this->isAdmin($user)
            || $user->hasPermission('attendance_register.approve_justification');
    }

    public function rejectJustification(User $user): bool
    {
        return $this->isAdmin($user)
            || $user->hasPermission('attendance_register.reject_justification')
            || $user->hasPermission('attendance_register.approve_justification');
    }

    public function correct(User $user): bool
    {
        return $this->isAdmin($user)
            || $user->hasPermission('attendance_register.correct')
            || $user->hasPermission('attendance.void');
    }

    public function reports(User $user): bool
    {
        return $this->isAdmin($user)
            || $user->hasPermission('attendance_register.reports')
            || $user->hasPermission('attendance_register.view_all');
    }

    public function export(User $user): bool
    {
        return $this->isAdmin($user)
            || $user->hasPermission('attendance_register.export')
            || $user->hasPermission('attendance_register.reports');
    }

    protected function isAdmin(User $user): bool
    {
        return $user->role === 'admin';
    }
}
