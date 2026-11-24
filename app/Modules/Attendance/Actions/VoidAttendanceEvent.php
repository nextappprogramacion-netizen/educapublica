<?php

namespace App\Modules\Attendance\Actions;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceEventAdjustment;
use App\Modules\Attendance\Services\AttendanceAuditService;

class VoidAttendanceEvent
{
    public function __construct(
        protected AttendanceAuditService $auditService
    ) {}

    public function execute(AttendanceEvent $event, string $reason, User $operator): AttendanceEventAdjustment
    {
        return $this->auditService->voidEvent($event, $reason, $operator);
    }
}
