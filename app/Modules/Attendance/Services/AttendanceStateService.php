<?php

namespace App\Modules\Attendance\Services;

use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Enums\StudentAttendanceState;
use App\Modules\Attendance\Models\AttendanceEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceStateService
{
    /**
     * Get the last valid (non-voided) event for a given student.
     */
    public function getLastValidEvent(int $studentId): ?AttendanceEvent
    {
        return AttendanceEvent::where('student_id', $studentId)
            ->valid()
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Determine whether the student is currently INSIDE or OUTSIDE the institution today.
     */
    public function getCurrentStatus(int $studentId): StudentAttendanceState
    {
        $lastEvent = $this->getLastValidEvent($studentId);

        if (! $lastEvent || $lastEvent->event_type !== AttendanceEventType::ENTRY || $lastEvent->is_unclosed) {
            return StudentAttendanceState::OUTSIDE;
        }

        $todayLima = Carbon::now('America/Lima')->toDateString();
        $lastEventLimaDate = $lastEvent->occurred_at->copy()->setTimezone('America/Lima')->toDateString();

        if ($lastEventLimaDate < $todayLima) {
            return StudentAttendanceState::OUTSIDE;
        }

        return StudentAttendanceState::INSIDE;
    }

    /**
     * Calculate summary metrics for today (America/Lima timezone).
     *
     * @return array{
     *     total_inside: int,
     *     entries_today: int,
     *     exits_today: int,
     *     total_scans_today: int
     * }
     */
    public function getTodayMetrics(): array
    {
        $todayLima = Carbon::now('America/Lima')->toDateString();
        $startUtc = Carbon::parse($todayLima, 'America/Lima')->startOfDay()->setTimezone('UTC');
        $endUtc = Carbon::parse($todayLima, 'America/Lima')->endOfDay()->setTimezone('UTC');

        $entriesToday = AttendanceEvent::valid()
            ->where('event_type', AttendanceEventType::ENTRY->value)
            ->whereBetween('occurred_at', [$startUtc, $endUtc])
            ->count();

        $exitsToday = AttendanceEvent::valid()
            ->where('event_type', AttendanceEventType::EXIT->value)
            ->whereBetween('occurred_at', [$startUtc, $endUtc])
            ->count();

        $totalScansToday = AttendanceEvent::whereBetween('occurred_at', [$startUtc, $endUtc])->count();

        // Count distinct students currently inside today:
        // A student is inside if their latest valid event today is an open ENTRY (not unclosed)
        $studentsInside = DB::table('attendance_events as ae1')
            ->select('ae1.student_id')
            ->whereBetween('ae1.occurred_at', [$startUtc, $endUtc])
            ->where('ae1.is_unclosed', false)
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('attendance_event_adjustments as aea')
                    ->whereColumn('aea.attendance_event_id', 'ae1.id')
                    ->where('aea.adjustment_type', 'VOID');
            })
            ->whereRaw('ae1.id = (
                SELECT ae2.id FROM attendance_events as ae2
                WHERE ae2.student_id = ae1.student_id
                AND ae2.occurred_at BETWEEN ? AND ?
                AND NOT EXISTS (
                    SELECT 1 FROM attendance_event_adjustments as aea2
                    WHERE aea2.attendance_event_id = ae2.id
                    AND aea2.adjustment_type = \'VOID\'
                )
                ORDER BY ae2.occurred_at DESC, ae2.id DESC
                LIMIT 1
            )', [$startUtc, $endUtc])
            ->where('ae1.event_type', AttendanceEventType::ENTRY->value)
            ->count();

        return [
            'total_inside' => $studentsInside,
            'entries_today' => $entriesToday,
            'exits_today' => $exitsToday,
            'total_scans_today' => $totalScansToday,
        ];
    }
}
