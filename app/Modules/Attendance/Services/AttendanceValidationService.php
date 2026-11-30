<?php

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\DTOs\AttendanceScanResult;
use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Enums\AttendanceRejectReason;
use App\Modules\Attendance\Models\AttendanceGate;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\QrIdentification\Enums\QrCodeStatus;
use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\QrIdentification\Services\QrTokenService;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;

class AttendanceValidationService
{
    public function __construct(
        protected QrTokenService $qrTokenService
    ) {}

    /**
     * Perform pre-transaction validation of gate, operator, and QR token.
     *
     * @return array{
     *     valid: bool,
     *     result: ?AttendanceScanResult,
     *     gate: ?AttendanceGate,
     *     student: ?Student,
     *     qrCode: ?StudentQrCode
     * }
     */
    public function validatePreTransaction(
        string $qrToken,
        AttendanceEventType $eventType,
        int $gateId,
        User $operator
    ): array {
        // 1. Validate Gate
        $gate = AttendanceGate::find($gateId);
        if (! $gate || ! $gate->is_active) {
            return [
                'valid' => false,
                'result' => AttendanceScanResult::reject(
                    AttendanceRejectReason::GATE_INACTIVE,
                    'El punto de control no existe o se encuentra inactivo.'
                ),
                'gate' => null,
                'student' => null,
                'qrCode' => null,
            ];
        }

        // 2. Validate Operator Permission
        $requiredPermission = match ($eventType) {
            AttendanceEventType::ENTRY => 'attendance.register_entry',
            AttendanceEventType::EXIT => 'attendance.register_exit',
        };

        if (
            $operator->role !== 'admin'
            && ! $operator->hasPermission($requiredPermission)
            && ! $operator->hasPermission('attendance.scan')
        ) {
            return [
                'valid' => false,
                'result' => AttendanceScanResult::reject(
                    AttendanceRejectReason::UNAUTHORIZED_OPERATOR,
                    'No tiene permisos autorizados para registrar este movimiento de asistencia.'
                ),
                'gate' => $gate,
                'student' => null,
                'qrCode' => null,
            ];
        }

        // 3. Validate QR Token
        $qrValidation = $this->qrTokenService->validate($qrToken);
        if (! $qrValidation->isValid) {
            $student = $qrValidation->student;
            $qrCode = $qrValidation->qrCode;

            $rejectReason = AttendanceRejectReason::QR_INVALID;
            if ($qrCode) {
                if ($qrCode->status === QrCodeStatus::REVOKED) {
                    $rejectReason = AttendanceRejectReason::QR_REVOKED;
                } elseif ($qrCode->status === QrCodeStatus::EXPIRED || ($qrCode->expires_at && $qrCode->expires_at->isPast())) {
                    $rejectReason = AttendanceRejectReason::QR_EXPIRED;
                }
            }

            if ($student && $student->status !== StudentStatus::Active) {
                $rejectReason = AttendanceRejectReason::STUDENT_INACTIVE;
            }

            return [
                'valid' => false,
                'result' => AttendanceScanResult::reject(
                    $rejectReason,
                    $qrValidation->errorMessage,
                    student: $student
                ),
                'gate' => $gate,
                'student' => $student,
                'qrCode' => $qrCode,
            ];
        }

        // 4. Validate active enrollment in current active SchoolYear (when configured)
        $student = $qrValidation->student;
        $activeSchoolYear = SchoolYear::where('is_active', true)->first()
            ?? SchoolYear::where('is_current', true)->first();

        if ($student && $activeSchoolYear) {
            $hasActiveEnrollment = StudentEnrollment::where('student_id', $student->id)
                ->where('school_year_id', $activeSchoolYear->id)
                ->where('status', EnrollmentStatus::Active)
                ->exists();

            if (! $hasActiveEnrollment) {
                return [
                    'valid' => false,
                    'result' => AttendanceScanResult::reject(
                        AttendanceRejectReason::STUDENT_NOT_ENROLLED,
                        AttendanceRejectReason::STUDENT_NOT_ENROLLED->message(),
                        student: $student
                    ),
                    'gate' => $gate,
                    'student' => $student,
                    'qrCode' => $qrValidation->qrCode,
                ];
            }
        }

        return [
            'valid' => true,
            'result' => null,
            'gate' => $gate,
            'student' => $student,
            'qrCode' => $qrValidation->qrCode,
        ];
    }
}
