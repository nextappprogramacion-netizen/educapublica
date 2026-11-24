<?php

namespace App\Modules\Attendance\Actions;

use App\Models\User;
use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Enums\AttendanceScheduleStatus;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceGate;
use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\Students\Models\Student;
use Carbon\Carbon;

class RegisterAttendanceEvent
{
    public function execute(
        Student $student,
        StudentQrCode $qrCode,
        AttendanceGate $gate,
        User $operator,
        AttendanceEventType $eventType,
        string $idempotencyKey,
        ?Carbon $occurredAt = null,
        string $source = 'SCANNER',
        ?string $notes = null,
        AttendanceScheduleStatus $scheduleStatus = AttendanceScheduleStatus::ON_TIME,
        int $minutesLate = 0,
        bool $isUnclosed = false
    ): AttendanceEvent {
        return AttendanceEvent::create([
            'student_id' => $student->id,
            'student_qr_code_id' => $qrCode->id,
            'attendance_gate_id' => $gate->id,
            'operator_id' => $operator->id,
            'event_type' => $eventType,
            'schedule_status' => $scheduleStatus,
            'minutes_late' => $minutesLate,
            'occurred_at' => $occurredAt ?? now(),
            'idempotency_key' => $idempotencyKey,
            'source' => $source,
            'notes' => $notes,
            'is_unclosed' => $isUnclosed,
        ]);
    }
}
