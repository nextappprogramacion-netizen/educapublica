<?php

namespace App\Modules\Attendance\Actions;

use App\Modules\Attendance\Services\AttendanceStateService;
use App\Modules\Students\Models\Student;

class GetStudentAttendanceStatus
{
    public function __construct(
        protected AttendanceStateService $stateService
    ) {}

    /**
     * @return array{
     *     student_id: int,
     *     student_code: string,
     *     full_name: string,
     *     current_status: string,
     *     last_event: array<string, mixed>|null
     * }
     */
    public function execute(Student $student): array
    {
        $status = $this->stateService->getCurrentStatus($student->id);
        $lastEvent = $this->stateService->getLastValidEvent($student->id);
        $lastEvent?->loadMissing('gate');

        return [
            'student_id' => $student->id,
            'student_code' => $student->code,
            'full_name' => $student->full_name,
            'current_status' => $status->value,
            'last_event' => $lastEvent ? [
                'id' => $lastEvent->id,
                'event_type' => $lastEvent->event_type->value,
                'event_label' => $lastEvent->event_type->label(),
                'occurred_at' => $lastEvent->occurred_at->toISOString(),
                'occurred_at_lima' => $lastEvent->occurred_at_lima,
                'gate_name' => $lastEvent->gate?->name,
                'is_unclosed' => $lastEvent->is_unclosed,
            ] : null,
        ];
    }
}
