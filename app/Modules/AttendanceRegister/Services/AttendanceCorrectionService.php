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
            $schoolYearId = $this->resolveSchoolYearIdForDate($limaDate);

            // If voiding a regularizing EXIT leaves an earlier ENTRY without subsequent EXIT on a past date, restore is_unclosed
            if ($event->event_type === AttendanceEventType::EXIT && $limaDate < Carbon::now('America/Lima')->toDateString()) {
                $refUtc = $event->occurred_at->copy();
                $remainingDayEvents = AttendanceEvent::where('student_id', $event->student_id)
                    ->valid()
                    ->where('occurred_at', '>=', $refUtc->copy()->subDay())
                    ->where('occurred_at', '<=', $refUtc->copy()->addDay())
                    ->orderBy('occurred_at')
                    ->orderBy('id')
                    ->get()
                    ->filter(fn (AttendanceEvent $ev) => $ev->occurred_at->copy()->setTimezone('America/Lima')->toDateString() === $limaDate);

                $lastRemaining = $remainingDayEvents->last();
                if ($lastRemaining && $lastRemaining->event_type === AttendanceEventType::ENTRY) {
                    $lastRemaining->update([
                        'is_unclosed' => true,
                        'unclosed_resolved_at' => null,
                    ]);
                }
            }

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
            if (! $gate || ! $gate->is_active) {
                throw new InvalidArgumentException('El punto de control seleccionado no existe o se encuentra inactivo.');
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
            // (and clear is_unclosed on an earlier ENTRY if this EXIT regularizes a missing departure)
            $resolvedUnclosedEntries = $this->assertAndReconcileDailySequence($lockedStudent->id, $occurredUtc, $dateLima);

            $schoolYearId = $this->resolveSchoolYearIdForDate($dateLima);

            if ($resolvedUnclosedEntries > 0) {
                AttendanceIncident::where('student_id', $lockedStudent->id)
                    ->whereDate('incident_date', $dateLima)
                    ->where('incident_type', AttendanceIncidentType::ENTRY_WITHOUT_EXIT)
                    ->whereIn('status', [AttendanceIncidentStatus::OPEN, AttendanceIncidentStatus::UNDER_REVIEW])
                    ->update([
                        'status' => AttendanceIncidentStatus::RESOLVED,
                        'resolution_notes' => "Salida regularizada mediante corrección administrativa #{$newEvent->id}: {$reason}",
                        'resolved_by' => $actor->id,
                        'resolved_at' => now(),
                    ]);
            }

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

    protected function assertAndReconcileDailySequence(int $studentId, Carbon $referenceUtc, string $dateLima): int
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
            )
            ->values();

        $state = StudentAttendanceState::OUTSIDE;
        /** @var AttendanceEvent|null $openEntry */
        $openEntry = null;
        $resolvedCount = 0;

        foreach ($events as $ev) {
            if ($ev->event_type === AttendanceEventType::ENTRY) {
                if ($state === StudentAttendanceState::INSIDE) {
                    throw new InvalidArgumentException(
                        "La corrección genera dos ingresos consecutivos inválidos en la fecha {$dateLima}."
                    );
                }
                // Treat an ENTRY (even one previously flagged is_unclosed due to missing exit) as INSIDE
                // so a subsequent manual EXIT on the same day can regularize it cleanly!
                $state = StudentAttendanceState::INSIDE;
                $openEntry = $ev;
            } else {
                if ($state === StudentAttendanceState::OUTSIDE) {
                    throw new InvalidArgumentException(
                        "La corrección genera una salida sin ingreso previo válido en la fecha {$dateLima}."
                    );
                }

                if ($openEntry && $openEntry->is_unclosed) {
                    $openEntry->update([
                        'is_unclosed' => false,
                        'unclosed_resolved_at' => now(),
                    ]);
                    $resolvedCount++;
                }

                $state = StudentAttendanceState::OUTSIDE;
                $openEntry = null;
            }
        }

        return $resolvedCount;
    }

    protected function resolveSchoolYearIdForDate(string $dateLima): ?int
    {
        return SchoolYear::query()
            ->whereDate('starts_at', '<=', $dateLima)
            ->whereDate('ends_at', '>=', $dateLima)
            ->orderByDesc('is_active')
            ->value('id')
            ?? SchoolYear::where('is_active', true)->value('id')
            ?? SchoolYear::where('is_current', true)->value('id');
    }
}
