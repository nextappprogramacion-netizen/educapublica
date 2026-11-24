<?php

namespace App\Modules\Attendance\DTOs;

use App\Modules\Attendance\Enums\AttendanceRejectReason;
use App\Modules\Attendance\Enums\AttendanceResultStatus;
use App\Modules\Attendance\Enums\AttendanceScheduleStatus;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Students\Models\Student;

readonly class AttendanceScanResult
{
    /**
     * @param  array<string, mixed>|null  $payload
     */
    public function __construct(
        public bool $success,
        public AttendanceResultStatus $status,
        public ?AttendanceRejectReason $rejectReason = null,
        public string $message = '',
        public ?AttendanceEvent $event = null,
        public ?Student $student = null,
        public ?string $currentStatus = null,
        public bool $isDuplicate = false,
        public ?array $payload = null,
    ) {}

    public static function success(
        AttendanceEvent $event,
        Student $student,
        string $currentStatus,
        bool $isDuplicate = false
    ): self {
        $currentEnrollment = $student->currentEnrollment;
        $classroom = $currentEnrollment?->classroom;
        $level = $classroom?->educationalLevel;

        $scheduleStatus = $event->schedule_status ?? AttendanceScheduleStatus::ON_TIME;
        $minutesLate = $event->minutes_late ?? 0;

        $payload = [
            'event_id' => $event->id,
            'event_type' => $event->event_type->value,
            'event_label' => $event->event_type->label(),
            'schedule_status' => $scheduleStatus->value,
            'schedule_status_label' => $scheduleStatus->label(),
            'minutes_late' => $minutesLate,
            'badge_classes' => $scheduleStatus->badgeClasses(),
            'occurred_at' => $event->occurred_at->toISOString(),
            'occurred_at_lima' => $event->occurred_at->copy()->setTimezone('America/Lima')->format('d/m/Y H:i:s'),
            'gate_id' => $event->attendance_gate_id,
            'gate_name' => $event->gate?->name,
            'student_id' => $student->id,
            'student_code' => $student->code,
            'first_name' => $student->first_name,
            'last_name' => $student->last_name,
            'full_name' => $student->full_name,
            'photo_url' => $student->photo_url,
            'classroom_name' => $classroom?->full_name,
            'educational_level' => $level?->name,
            'current_status' => $currentStatus,
            'is_duplicate' => $isDuplicate,
        ];

        if ($isDuplicate) {
            $message = "Movimiento duplicado ignorado (idempotencia). Ya registrado anteriormente a las {$payload['occurred_at_lima']}.";
        } elseif ($scheduleStatus === AttendanceScheduleStatus::TARDY) {
            $message = "{$event->event_type->label()} registrado con TARDANZA ({$minutesLate} min) para {$student->full_name}.";
        } elseif ($scheduleStatus === AttendanceScheduleStatus::EARLY_DEPARTURE) {
            $message = "{$event->event_type->label()} registrado como SALIDA ANTICIPADA para {$student->full_name}.";
        } elseif ($scheduleStatus === AttendanceScheduleStatus::EXTRAORDINARY) {
            $message = "{$event->event_type->label()} registrado en DÍA NO LECTIVO para {$student->full_name}.";
        } else {
            $message = "{$event->event_type->label()} registrado exitosamente para {$student->full_name}.";
        }

        return new self(
            success: true,
            status: $isDuplicate ? AttendanceResultStatus::DUPLICATE : AttendanceResultStatus::SUCCESS,
            rejectReason: null,
            message: $message,
            event: $event,
            student: $student,
            currentStatus: $currentStatus,
            isDuplicate: $isDuplicate,
            payload: $payload,
        );
    }

    public static function reject(
        AttendanceRejectReason $reason,
        ?string $customMessage = null,
        ?Student $student = null,
        ?string $currentStatus = null
    ): self {
        $payload = null;
        if ($student) {
            $currentEnrollment = $student->currentEnrollment;
            $classroom = $currentEnrollment?->classroom;
            $level = $classroom?->educationalLevel;

            $payload = [
                'student_id' => $student->id,
                'student_code' => $student->code,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'full_name' => $student->full_name,
                'photo_url' => $student->photo_url,
                'classroom_name' => $classroom?->full_name,
                'educational_level' => $level?->name,
                'current_status' => $currentStatus,
            ];
        }

        return new self(
            success: false,
            status: AttendanceResultStatus::REJECTED,
            rejectReason: $reason,
            message: $customMessage ?? $reason->message(),
            event: null,
            student: $student,
            currentStatus: $currentStatus,
            isDuplicate: false,
            payload: $payload,
        );
    }
}
