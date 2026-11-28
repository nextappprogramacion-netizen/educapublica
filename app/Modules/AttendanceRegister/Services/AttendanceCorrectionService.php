<?php

namespace App\Modules\AttendanceRegister\Services;

use App\Models\User;
use App\Modules\Attendance\Actions\RegisterAttendanceEvent;
use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Enums\StudentAttendanceState;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceEventAdjustment;
use App\Modules\Attendance\Models\AttendanceGate;
use App\Modules\Attendance\Services\AttendanceAuditService;
use App\Modules\Attendance\Services\AttendanceScheduleService;
use App\Modules\AttendanceRegister\Enums\AttendanceIncidentStatus;
use App\Modules\AttendanceRegister\Enums\AttendanceIncidentType;
use App\Modules\AttendanceRegister\Models\AttendanceIncident;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\Students\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Facade over the central Attendance Engine's adjustment and registration primitives.
 * Never mutates or deletes original AttendanceEvent rows.
 */
class AttendanceCorrectionService
{
    public function __construct(
        protected AttendanceAuditService $auditService,
        protected AttendanceScheduleService $scheduleService,
        protected RegisterAttendanceEvent $registerEventAction
    ) {}

    /**
     * Administratively void an erroneous/duplicate attendance event and record an audit trail.
     */
    public function voidEvent(AttendanceEvent $event, string $reason, User $actor): AttendanceEventAdjustment
    {
        return DB::transaction(function () use ($event, $reason, $actor) {
            $adjustment = $this->auditService->voidEvent($event, $reason, $actor);

            $limaDate = $event->occurred_at->copy()->setTimezone('America/Lima')->toDateString();
            $schoolYearId = SchoolYear::where('is_active', true)->value('id')
                ?? SchoolYear::where('is_current', true)->value('id');

            AttendanceIncident::create([
                'student_id' => $event->student_id,
                'attendance_event_id' => $event->id,
                'school_year_id' => $schoolYearId,
                'incident_date' => $limaDate,
                'incident_type' => AttendanceIncidentType::ADMIN_CORRECTION,
                'status' => AttendanceIncidentStatus::RESOLVED,
                'description' => "Anulación administrativa de evento #{$event->id} ({$event->event_type->value}): ".trim($reason),
                'resolution_notes' => 'Ajuste VOID registrado en attendance_event_adjustments.',
                'reported_by' => $actor->id,
                'resolved_by' => $actor->id,
                'resolved_at' => now(),
            ]);

            return $adjustment;
        });
    }

    /**
     * Register an omitted ENTRY or EXIT (or replacement movement after voiding an erroneous one),
     * revalidating that the resulting daily movement sequence is strictly valid.
     */
    public function registerManualCorrection(
        Student $student,
        AttendanceEventType $eventType,
        string $dateLima,
        string $timeLima,
        int $gateId,
        string $reason,
        User $actor
    ): AttendanceEvent {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new InvalidArgumentException('El motivo de la corrección debe contener al menos 5 caracteres.');
        }

        return DB::transaction(function () use ($student, $eventType, $dateLima, $timeLima, $gateId, $reason, $actor) {
            $lockedStudent = Student::whereKey($student->id)->lockForUpdate()->firstOrFail();

            $gate = AttendanceGate::find($gateId);
            if (! $gate) {
                throw new InvalidArgumentException('El punto de control seleccionado no existe.');
            }

            $qrCode = StudentQrCode::where('student_id', $lockedStudent->id)
                ->orderByRaw("CASE WHEN status = 'ACTIVE' THEN 0 ELSE 1 END")
                ->latest('id')
                ->first();

            if (! $qrCode) {
                throw new InvalidArgumentException(
                    'El alumno debe tener al menos una credencial QR registrada en el sistema para vincular la corrección.'
                );
            }

            $normalizedTime = strlen($timeLima) === 5 ? $timeLima.':00' : $timeLima;
            $occurredLima = Carbon::parse("{$dateLima} {$normalizedTime}", 'America/Lima');
            $occurredUtc = $occurredLima->copy()->setTimezone('UTC');

            ['status' => $scheduleStatus, 'minutes_late' => $minutesLate] = $this->scheduleService->evaluateSchedule(
                $lockedStudent,
                $eventType,
                $occurredUtc
            );

            $newEvent = $this->registerEventAction->execute(
                student: $lockedStudent,
                qrCode: $qrCode,
                gate: $gate,
                operator: $actor,
                eventType: $eventType,
                idempotencyKey: (string) Str::uuid(),
                occurredAt: $occurredUtc,
                source: 'ADMIN_CORRECTION',
                notes: "[Corrección administrativa] {$reason}",
                scheduleStatus: $scheduleStatus,
                minutesLate: $minutesLate,
                isUnclosed: false
            );

            // Revalidate the entire daily sequence after inserting the manual correction
            $this->assertDailySequenceValid($lockedStudent->id, $occurredUtc, $dateLima);

            $schoolYearId = SchoolYear::where('is_active', true)->value('id')
                ?? SchoolYear::where('is_current', true)->value('id');

            AttendanceIncident::create([
                'student_id' => $lockedStudent->id,
                'attendance_event_id' => $newEvent->id,
                'school_year_id' => $schoolYearId,
                'incident_date' => $dateLima,
                'incident_type' => AttendanceIncidentType::ADMIN_CORRECTION,
                'status' => AttendanceIncidentStatus::RESOLVED,
                'description' => "Registro administrativo de {$eventType->label()} ({$normalizedTime}): {$reason}",
                'resolution_notes' => "Evento #{$newEvent->id} creado mediante corrección autorizada.",
                'reported_by' => $actor->id,
                'resolved_by' => $actor->id,
                'resolved_at' => now(),
            ]);

            return $newEvent;
        });
    }

    protected function assertDailySequenceValid(int $studentId, Carbon $referenceUtc, string $dateLima): void
    {
        $events = AttendanceEvent::where('student_id', $studentId)
            ->valid()
            ->where('occurred_at', '>=', $referenceUtc->copy()->subDay())
            ->where('occurred_at', '<=', $referenceUtc->copy()->addDay())
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get()
            ->filter(
                fn (AttendanceEvent $ev): bool => $ev->occurred_at->copy()->setTimezone('America/Lima')->toDateString() === $dateLima
            );

        $state = StudentAttendanceState::OUTSIDE;

        foreach ($events as $ev) {
            if ($ev->event_type === AttendanceEventType::ENTRY) {
                if ($state === StudentAttendanceState::INSIDE) {
                    throw new InvalidArgumentException(
                        "La corrección genera dos ingresos consecutivos inválidos en la fecha {$dateLima}."
                    );
                }
                $state = $ev->is_unclosed ? StudentAttendanceState::OUTSIDE : StudentAttendanceState::INSIDE;
            } else {
                if ($state === StudentAttendanceState::OUTSIDE) {
                    throw new InvalidArgumentException(
                        "La corrección genera una salida sin ingreso previo válido en la fecha {$dateLima}."
                    );
                }
                $state = StudentAttendanceState::OUTSIDE;
            }
        }
    }
}
