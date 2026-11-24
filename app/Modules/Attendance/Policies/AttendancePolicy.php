<?php

namespace App\Modules\Attendance\Policies;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceEvent;

class AttendancePolicy
{
    /**
     * Check if user can scan or register attendance.
     */
    public function scan(User $user): bool
    {
        return $user->hasPermission('attendance.scan')
            || $user->hasPermission('attendance.register_entry')
            || $user->hasPermission('attendance.register_exit')
            || $user->role === 'admin';
    }

    /**
     * Check if user can view attendance history and logs.
     */
    public function viewHistory(User $user): bool
    {
        return $user->hasPermission('attendance.history')
            || $user->hasPermission('attendance.view')
            || $user->role === 'admin';
    }

    /**
     * Check if user can administratively void an attendance event.
     */
    public function void(User $user, AttendanceEvent $event): bool
    {
        if ($event->is_voided) {
            return false;
        }

        return $user->hasPermission('attendance.void')
            || $user->hasPermission('attendance.manage')
            || $user->role === 'admin';
    }

    /**
     * Check if user can manage attendance gates.
     */
    public function manageGates(User $user): bool
    {
        return $user->hasPermission('attendance.manage_gates')
            || $user->role === 'admin';
    }
}
