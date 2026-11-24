<?php

namespace App\Modules\QrIdentification\Services;

use App\Modules\QrIdentification\DTOs\GeneratedToken;
use App\Modules\QrIdentification\DTOs\QrValidationResult;
use App\Modules\QrIdentification\Enums\QrCodeStatus;
use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\Students\Enums\StudentStatus;

class QrTokenService
{
    /**
     * Generate a cryptographically secure random token and its SHA-256 hash.
     * The plain token has 256 bits of entropy (32 random bytes -> 64 hex characters).
     */
    public function generateToken(): GeneratedToken
    {
        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = $this->hashToken($plainToken);

        return new GeneratedToken(
            plainToken: $plainToken,
            tokenHash: $tokenHash,
        );
    }

    /**
     * Hash a plain token using SHA-256.
     */
    public function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    /**
     * Validate a QR token for the attendance control system.
     *
     * 1. Receives token.
     * 2. Calculates SHA-256 hash.
     * 3. Finds identification.
     * 4. Checks active status.
     * 5. Checks expiration.
     * 6. Checks student is active.
     * 7. Returns structured validation result with student details.
     * 8. Rejects inexistent or revoked tokens.
     */
    public function validate(string $token): QrValidationResult
    {
        $token = trim($token);

        if ($token === '') {
            return QrValidationResult::failure('Token no proporcionado.');
        }

        // Support full URLs if QR was encoded with url_pattern: extract token
        $urlPattern = config('qr.url_pattern');
        if ($urlPattern && str_contains($urlPattern, '{token}')) {
            $prefix = explode('{token}', $urlPattern)[0];
            if (str_starts_with($token, $prefix)) {
                $token = substr($token, strlen($prefix));
            }
        }

        $tokenHash = $this->hashToken($token);

        /** @var StudentQrCode|null $qrCode */
        $qrCode = StudentQrCode::with([
            'student.currentEnrollment.classroom.educationalLevel',
            'student.currentEnrollment.schoolYear',
        ])
            ->where('token_hash', $tokenHash)
            ->first();

        if (! $qrCode) {
            return QrValidationResult::failure('Identificación QR no registrada o inexistente.');
        }

        $student = $qrCode->student;

        if ($qrCode->status === QrCodeStatus::REVOKED) {
            return QrValidationResult::failure('Identificación QR revocada. No se permite el acceso.', $student, $qrCode);
        }

        if ($qrCode->status === QrCodeStatus::EXPIRED || ($qrCode->expires_at && $qrCode->expires_at->isPast())) {
            return QrValidationResult::failure('Identificación QR expirada.', $student, $qrCode);
        }

        if (! $student) {
            return QrValidationResult::failure('Alumno asociado no encontrado.', null, $qrCode);
        }

        if ($student->status !== StudentStatus::Active) {
            return QrValidationResult::failure("El alumno no se encuentra en estado ACTIVO (Estado actual: {$student->status->value}).", $student, $qrCode);
        }

        return QrValidationResult::success($student, $qrCode);
    }
}
