<?php

namespace App\Modules\Attendance\Services;

use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Enums\AttendanceScheduleStatus;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Services\SchoolCalendarService;
use App\Modules\Students\Models\Student;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class AttendanceScheduleService
{
    public function __construct(
        protected SchoolCalendarService $calendarService
    ) {}

    /**
     * Calculate the schedule status (ON_TIME, TARDY, EARLY_DEPARTURE, EXTRAORDINARY)
     * and minutes late based on the student's assigned classroom and shift.
     *
     * @return array{
     *     status: AttendanceScheduleStatus,
     *     minutes_late: int
     * }
     */
    public function evaluateSchedule(
        Student $student,
        AttendanceEventType $eventType,
        CarbonInterface $occurredAt
    ): array {
        $limaTime = Carbon::parse($occurredAt)->setTimezone('America/Lima');
        $institution = Institution::current();

        // 1. Check if today is an official school/academic day
        if (! $this->calendarService->isSchoolDay($limaTime)) {
            return [
                'status' => AttendanceScheduleStatus::EXTRAORDINARY,
                'minutes_late' => 0,
            ];
        }

        // 2. Resolve student's current shift
        $student->loadMissing('currentEnrollment.classroom.shift');
        /** @var SchoolShift|null $shift */
        $shift = $student->currentEnrollment?->classroom?->shift;

        if (! $shift) {
            return [
                'status' => AttendanceScheduleStatus::ON_TIME,
                'minutes_late' => 0,
            ];
        }

        // 3. Evaluate ENTRY movement (Punctual vs Tardy)
        if ($eventType === AttendanceEventType::ENTRY) {
            $toleranceMinutes = $shift->custom_tolerance_minutes
                ?? $institution?->entry_tolerance_minutes
                ?? 10;

            $timeStr = strlen($shift->start_time) === 5 ? $shift->start_time.':00' : $shift->start_time;
            $shiftStart = Carbon::parse($limaTime->toDateString().' '.$timeStr, 'America/Lima');
            $toleranceLimit = $shiftStart->copy()->addMinutes($toleranceMinutes);

            if ($limaTime->greaterThan($toleranceLimit)) {
                $minutesLate = (int) $shiftStart->diffInMinutes($limaTime);

                return [
                    'status' => AttendanceScheduleStatus::TARDY,
                    'minutes_late' => max(1, $minutesLate),
                ];
            }

            return [
                'status' => AttendanceScheduleStatus::ON_TIME,
                'minutes_late' => 0,
            ];
        }

        // 4. Evaluate EXIT movement (Normal vs Early Departure)
        $earlyExitTolerance = $shift->custom_early_exit_tolerance_minutes
            ?? $institution?->early_exit_tolerance_minutes
            ?? 15;

        $endTimeStr = strlen($shift->end_time) === 5 ? $shift->end_time.':00' : $shift->end_time;
        $shiftEnd = Carbon::parse($limaTime->toDateString().' '.$endTimeStr, 'America/Lima');

        $earlyLimit = $shiftEnd->copy()->subMinutes($earlyExitTolerance);

        if ($limaTime->lessThan($earlyLimit)) {
            return [
                'status' => AttendanceScheduleStatus::EARLY_DEPARTURE,
                'minutes_late' => 0,
            ];
        }

        return [
            'status' => AttendanceScheduleStatus::ON_TIME,
            'minutes_late' => 0,
        ];
    }
}
