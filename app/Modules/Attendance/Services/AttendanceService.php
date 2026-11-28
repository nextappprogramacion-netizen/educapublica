<?php

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Actions\RegisterAttendanceEvent;
use App\Modules\Attendance\DTOs\AttendanceScanResult;
use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Enums\AttendanceRejectReason;
use App\Modules\Attendance\Enums\StudentAttendanceState;
use App\Modules\Attendance\Enums\UnclosedDeparturePolicy;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceGate;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\QrIdentification\Services\QrTokenService;
use App\Modules\Students\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class AttendanceService
{
    public function __construct(
        protected AttendanceValidationService $validationService,
        protected AttendanceStateService $stateService,
        protected AttendanceScheduleService $scheduleService,
        protected RegisterAttendanceEvent $registerAction,
        protected QrTokenService $qrTokenService
    ) {}

    /**
     * Explicitly register a student ENTRY movement.
     */
    public function registerEntry(
        string $qrToken,
        ?string $idempotencyKey,
        int $gateId,
        User $operator,
        string $source = 'SCANNER',
        ?string $notes = null,
        ?Carbon $occurredAt = null
    ): AttendanceScanResult {
        return $this->processScan(
            qrToken: $qrToken,
            eventType: AttendanceEventType::ENTRY,
            idempotencyKey: $idempotencyKey,
            gateId: $gateId,
            operator: $operator,
            source: $source,
            notes: $notes,
            occurredAt: $occurredAt
        );
    }

    /**
     * Explicitly register a student EXIT movement.
     */
    public function registerExit(
        string $qrToken,
        ?string $idempotencyKey,
        int $gateId,
        User $operator,
        string $source = 'SCANNER',
        ?string $notes = null,
        ?Carbon $occurredAt = null
    ): AttendanceScanResult {
        return $this->processScan(
            qrToken: $qrToken,
            eventType: AttendanceEventType::EXIT,
            idempotencyKey: $idempotencyKey,
            gateId: $gateId,
            operator: $operator,
            source: $source,
            notes: $notes,
            occurredAt: $occurredAt
        );
    }

    /**
     * Process an attendance scan operation with high concurrency protection and strict idempotency.
     *
     * @param  string  $qrToken  Plain token from QR reader or camera
     * @param  AttendanceEventType  $eventType  ENTRY or EXIT (strictly manual mode)
     * @param  string|null  $idempotencyKey  Unique UUID from client or auto-generated
     * @param  int  $gateId  ID of the active attendance gate
     * @param  User  $operator  Authenticated user performing the scan
     * @param  string  $source  Source of scan (SCANNER, CAMERA, MANUAL)
     * @param  string|null  $notes  Optional operator notes
     * @param  Carbon|null  $occurredAt  Optional custom timestamp for tests or offline sync
     */
    public function processScan(
        string $qrToken,
        AttendanceEventType $eventType,
        ?string $idempotencyKey,
        int $gateId,
        User $operator,
        string $source = 'SCANNER',
        ?string $notes = null,
        ?Carbon $occurredAt = null
    ): AttendanceScanResult {
        $idempotencyKey = $idempotencyKey ?: (string) Str::uuid();
        $scanTime = $occurredAt ?? Carbon::now('UTC');

        // 1. Fast idempotency check (pre-transaction)
        $existingEvent = AttendanceEvent::with([
            'student.currentEnrollment.classroom.educationalLevel',
            'gate',
            'qrCode',
        ])
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingEvent) {
            return $this->resolveIdempotentHit($existingEvent, $qrToken, $eventType, $gateId);
        }

        // 2. Pre-transaction validation (Gate, Operator permissions, QR validity, Student active status)
        $validation = $this->validationService->validatePreTransaction($qrToken, $eventType, $gateId, $operator);
        if (! $validation['valid']) {
            return $validation['result'];
        }

        /** @var AttendanceGate $gate */
        $gate = $validation['gate'];
        /** @var Student $student */
        $student = $validation['student'];
        /** @var StudentQrCode $qrCode */
        $qrCode = $validation['qrCode'];

        // 3. PostgreSQL Transaction with Pessimistic Locking (lockForUpdate)
        try {
            return DB::transaction(function () use (
                $student,
                $qrCode,
                $gate,
                $operator,
                $eventType,
                $idempotencyKey,
                $source,
                $notes,
                $scanTime
            ) {
                // Secondary idempotency check inside transaction
                $raceEvent = AttendanceEvent::with(['student.currentEnrollment.classroom.educationalLevel', 'gate', 'qrCode'])
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();
                if ($raceEvent) {
                    return $this->resolveIdempotentHit($raceEvent, $qrToken, $eventType, $gateId);
                }

                // Acquire exclusive row lock on Student record to serialize attendance checks
                $lockedStudent = Student::whereKey($student->id)->lockForUpdate()->firstOrFail();

                // Fetch latest valid (non-voided) event under lock
                $lastValidEvent = AttendanceEvent::where('student_id', $lockedStudent->id)
                    ->valid()
                    ->orderByDesc('occurred_at')
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                $currentState = ($lastValidEvent && $lastValidEvent->event_type === AttendanceEventType::ENTRY)
                    ? StudentAttendanceState::INSIDE
                    : StudentAttendanceState::OUTSIDE;

                $scanLima = $scanTime->copy()->setTimezone('America/Lima');

                // Check for unclosed departure from previous days
                if ($lastValidEvent && $lastValidEvent->event_type === AttendanceEventType::ENTRY) {
                    $lastEventLima = $lastValidEvent->occurred_at->copy()->setTimezone('America/Lima');
                    $isPreviousDay = $lastEventLima->toDateString() < $scanLima->toDateString();

                    if ($isPreviousDay) {
                        if ($eventType === AttendanceEventType::ENTRY) {
                            $policy = Institution::current()?->unclosed_departure_policy
                                ?? UnclosedDeparturePolicy::AUTO_RESOLVE_NEXT_DAY_ENTRY;

                            // Mark yesterday's entry as unclosed departure
                            $lastValidEvent->update([
                                'is_unclosed' => true,
                                'unclosed_resolved_at' => $policy === UnclosedDeparturePolicy::FLAG_OMITTED_FOR_INSPECTION
                                    ? null
                                    : $scanTime,
                            ]);

                            // Reset current state to OUTSIDE so the student can enter today
                            $currentState = StudentAttendanceState::OUTSIDE;
                        } else {
                            // Cannot register today's EXIT against a previous day's unclosed ENTRY
                            $currentState = StudentAttendanceState::OUTSIDE;
                        }
                    } elseif ($lastValidEvent->is_unclosed) {
                        $currentState = StudentAttendanceState::OUTSIDE;
                    }
                }

                // Validate movement sequence strictly:
                // ENTRY requires OUTSIDE
                if ($eventType === AttendanceEventType::ENTRY && $currentState === StudentAttendanceState::INSIDE) {
                    return AttendanceScanResult::reject(
                        AttendanceRejectReason::STUDENT_ALREADY_INSIDE,
                        'El alumno ya tiene un ingreso registrado y todavía no registra su salida.',
                        student: $lockedStudent,
                        currentStatus: $currentState->value
                    );
                }

                // EXIT requires INSIDE
                if ($eventType === AttendanceEventType::EXIT && $currentState === StudentAttendanceState::OUTSIDE) {
                    return AttendanceScanResult::reject(
                        AttendanceRejectReason::STUDENT_NOT_INSIDE,
                        'El alumno no tiene un ingreso pendiente de salida.',
                        student: $lockedStudent,
                        currentStatus: $currentState->value
                    );
                }

                // Calculate schedule status and late minutes
                ['status' => $scheduleStatus, 'minutes_late' => $minutesLate] = $this->scheduleService->evaluateSchedule(
                    $lockedStudent,
                    $eventType,
                    $scanTime
                );

                // Register event
                $event = $this->registerAction->execute(
                    student: $lockedStudent,
                    qrCode: $qrCode,
                    gate: $gate,
                    operator: $operator,
                    eventType: $eventType,
                    idempotencyKey: $idempotencyKey,
                    occurredAt: $scanTime,
                    source: $source,
                    notes: $notes,
                    scheduleStatus: $scheduleStatus,
                    minutesLate: $minutesLate,
                    isUnclosed: false
                );

                $newStatus = $eventType === AttendanceEventType::ENTRY
                    ? StudentAttendanceState::INSIDE->value
                    : StudentAttendanceState::OUTSIDE->value;

                $event->load(['gate', 'student.currentEnrollment.classroom.educationalLevel']);

                return AttendanceScanResult::success(
                    $event,
                    $lockedStudent,
                    $newStatus,
                    isDuplicate: false
                );
            });
        } catch (Throwable $e) {
            report($e);

            return AttendanceScanResult::reject(
                AttendanceRejectReason::CONCURRENCY_ERROR,
                'Error al procesar la asistencia: '.$e->getMessage(),
                student: $student
            );
        }
    }

    /**
     * Resolve a repeated idempotency_key: return the original result if the payload matches,
     * or reject with IDEMPOTENCY_CONFLICT if reused with different parameters.
     */
    protected function resolveIdempotentHit(
        AttendanceEvent $existingEvent,
        string $qrToken,
        AttendanceEventType $eventType,
        int $gateId
    ): AttendanceScanResult {
        $incomingHash = $this->extractTokenHash($qrToken);
        $matchesToken = $existingEvent->qrCode && hash_equals($existingEvent->qrCode->token_hash, $incomingHash);
        $matchesType = $existingEvent->event_type === $eventType;
        $matchesGate = $existingEvent->attendance_gate_id === $gateId;

        if (! $matchesToken || ! $matchesType || ! $matchesGate) {
            return AttendanceScanResult::reject(
                AttendanceRejectReason::IDEMPOTENCY_CONFLICT,
                AttendanceRejectReason::IDEMPOTENCY_CONFLICT->message(),
                student: $existingEvent->student,
                currentStatus: $this->stateService->getCurrentStatus($existingEvent->student_id)->value
            );
        }

        $studentStatus = $this->stateService->getCurrentStatus($existingEvent->student_id);

        return AttendanceScanResult::success(
            $existingEvent,
            $existingEvent->student,
            $studentStatus->value,
            isDuplicate: true
        );
    }

    protected function extractTokenHash(string $token): string
    {
        $clean = trim($token);
        $urlPattern = config('qr.url_pattern');

        if ($urlPattern && str_contains($urlPattern, '{token}')) {
            $prefix = explode('{token}', $urlPattern)[0];
            if (str_starts_with($clean, $prefix)) {
                $clean = substr($clean, strlen($prefix));
            }
        }

        return $this->qrTokenService->hashToken($clean);
    }
}
