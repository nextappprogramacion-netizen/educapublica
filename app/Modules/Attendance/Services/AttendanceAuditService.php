<?php

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Enums\AttendanceAdjustmentType;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceEventAdjustment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AttendanceAuditService
{
    /**
     * Mark an attendance event as VOID with an auditable reason and user.
     *
     * @throws InvalidArgumentException
     */
    public function voidEvent(AttendanceEvent $event, string $reason, User $operator): AttendanceEventAdjustment
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('El motivo de anulación es obligatorio.');
        }

        return DB::transaction(function () use ($event, $reason, $operator) {
            // Lock event for update
            $lockedEvent = AttendanceEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();

            // Check if already voided
            $existingVoid = AttendanceEventAdjustment::where('attendance_event_id', $lockedEvent->id)
                ->where('adjustment_type', AttendanceAdjustmentType::VOID->value)
                ->lockForUpdate()
                ->first();

            if ($existingVoid) {
                throw new InvalidArgumentException('Este movimiento ya ha sido anulado previamente.');
            }

            return AttendanceEventAdjustment::create([
                'attendance_event_id' => $lockedEvent->id,
                'adjustment_type' => AttendanceAdjustmentType::VOID,
                'reason' => $reason,
                'created_by' => $operator->id,
            ]);
        });
    }
}
