<?php

namespace App\Modules\QrIdentification\Actions;

use App\Models\User;
use App\Modules\QrIdentification\Enums\QrCodeStatus;
use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegenerateStudentQr
{
    public function __construct(
        protected GenerateStudentQr $generateAction,
        protected RevokeStudentQr $revokeAction
    ) {}

    /**
     * Invalidate active QR code and issue a brand new secure QR token.
     * Everything is performed atomically inside a PostgreSQL transaction.
     *
     * @return array{qrCode: StudentQrCode, plainToken: string, qrDataUri: string, previousQrCode: ?StudentQrCode}
     */
    public function execute(Student $student, string $reason, ?User $user = null): array
    {
        if ($student->status !== StudentStatus::Active) {
            throw ValidationException::withMessages([
                'student' => "Solo se puede regenerar una identificación QR a alumnos en estado ACTIVO (estado actual: {$student->status->value}).",
            ]);
        }

        return DB::transaction(function () use ($student, $reason, $user) {
            /** @var StudentQrCode|null $activeQr */
            $activeQr = StudentQrCode::where('student_id', $student->id)
                ->where('status', QrCodeStatus::ACTIVE->value)
                ->lockForUpdate()
                ->first();

            if (! $activeQr) {
                throw ValidationException::withMessages([
                    'student' => "El alumno {$student->full_name} no tiene una identificación QR activa para regenerar.",
                ]);
            }

            // 1. Revoke previous QR immediately
            $revokedQr = $this->revokeAction->execute(
                $activeQr,
                'Regeneración de código QR: '.trim($reason),
                $user
            );

            // 2. Issue a brand new QR identification
            $result = $this->generateAction->execute($student, $user);

            return [
                'qrCode' => $result['qrCode'],
                'plainToken' => $result['plainToken'],
                'qrDataUri' => $result['qrDataUri'],
                'previousQrCode' => $revokedQr,
            ];
        });
    }
}
