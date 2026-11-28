<?php

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Enums\AttendanceAdjustmentType;
use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Enums\StudentAttendanceState;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceEventAdjustment;
use App\Modules\Students\Models\Student;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AttendanceAuditService
{
    /**
     * Mark an attendance event as VOID with an auditable reason and user,
     * ensuring the remaining daily attendance sequence stays consistent.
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
            // Lock student row first to serialize concurrent scans/voids
            Student::whereKey($event->student_id)->lockForUpdate()->firstOrFail();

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

            // Verify that voiding this event does not leave an inconsistent daily sequence
            $this->ensureRemainingSequenceIsValid($lockedEvent);

            return AttendanceEventAdjustment::create([
                'attendance_event_id' => $lockedEvent->id,
                'adjustment_type' => AttendanceAdjustmentType::VOID,
                'reason' => $reason,
                'created_by' => $operator->id,
            ]);
        });
    }

    /**
     * Validate that removing the target event from the student's valid movements
     * on that day does not produce consecutive ENTRYs, consecutive EXITs, or an orphan EXIT.
     *
     * @throws InvalidArgumentException
     */
    protected function ensureRemainingSequenceIsValid(AttendanceEvent $targetEvent): void
    {
        $limaDate = $targetEvent->occurred_at->copy()->setTimezone('America/Lima')->toDateString();

        $remainingEvents = AttendanceEvent::where('student_id', $targetEvent->student_id)
            ->valid()
            ->where('id', '!=', $targetEvent->id)
            ->where('occurred_at', '>=', $targetEvent->occurred_at->copy()->subDay())
            ->where('occurred_at', '<=', $targetEvent->occurred_at->copy()->addDay())
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get()
            ->filter(
                fn (AttendanceEvent $ev): bool => $ev->occurred_at->copy()->setTimezone('America/Lima')->toDateString() === $limaDate
            );

        $state = StudentAttendanceState::OUTSIDE;

        foreach ($remainingEvents as $remaining) {
            if ($remaining->event_type === AttendanceEventType::ENTRY) {
                if ($state === StudentAttendanceState::INSIDE) {
                    throw new InvalidArgumentException(
                        "No se puede anular este movimiento porque dejaría dos ingresos consecutivos el {$limaDate}. Anule primero el movimiento dependiente."
                    );
                }

                $state = $remaining->is_unclosed
                    ? StudentAttendanceState::OUTSIDE
                    : StudentAttendanceState::INSIDE;
            } elseif ($remaining->event_type === AttendanceEventType::EXIT) {
                if ($state === StudentAttendanceState::OUTSIDE) {
                    throw new InvalidArgumentException(
                        "No se puede anular este movimiento porque dejaría una salida sin ingreso previo el {$limaDate}. Anule primero la salida asociada."
                    );
                }

                $state = StudentAttendanceState::OUTSIDE;
            }
        }
    }
}
