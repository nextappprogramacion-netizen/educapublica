<?php

namespace App\Modules\QrIdentification\Actions;

use App\Models\User;
use App\Modules\QrIdentification\Enums\QrCodeStatus;
use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\QrIdentification\Services\QrGeneratorService;
use App\Modules\QrIdentification\Services\QrTokenService;
use App\Modules\QrIdentification\Services\StudentCardService;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GenerateStudentQr
{
    public function __construct(
        protected QrTokenService $tokenService,
        protected QrGeneratorService $generatorService,
        protected StudentCardService $cardService
    ) {}

    /**
     * Generate and issue an active QR code for a student.
     *
     * @return array{qrCode: StudentQrCode, plainToken: string, qrDataUri: string}
     */
    public function execute(Student $student, ?User $user = null): array
    {
        if ($student->status !== StudentStatus::Active) {
            throw ValidationException::withMessages([
                'student' => "Solo se puede emitir una identificación QR a alumnos en estado ACTIVO (estado actual: {$student->status->value}).",
            ]);
        }

        // Enforce rule: A student cannot have more than one active QR
        if ($student->hasActiveQr()) {
            throw ValidationException::withMessages([
                'student' => "El alumno {$student->full_name} ya cuenta con una identificación QR activa. Para sustituirla debe regenerarla o revocarla.",
            ]);
        }

        return DB::transaction(function () use ($student, $user) {
            $token = $this->tokenService->generateToken();
            $svgContent = $this->generatorService->generateSvgString($token->plainToken);
            $pngBinary = function_exists('imagecreatefrompng') || extension_loaded('gd')
                ? $this->generatorService->generatePngBinary($token->plainToken)
                : null;

            // Store QR image securely in private storage (SVG vector + PNG if GD available)
            $this->cardService->storeQrImage($token->tokenHash, $svgContent, $pngBinary);

            $expiresInDays = config('qr.expires_in_days');
            $expiresAt = $expiresInDays ? now()->addDays((int) $expiresInDays) : null;

            $qrCode = StudentQrCode::create([
                'student_id' => $student->id,
                'token_hash' => $token->tokenHash,
                'status' => QrCodeStatus::ACTIVE,
                'issued_at' => now(),
                'expires_at' => $expiresAt,
                'created_by' => $user?->id,
            ]);

            $qrDataUri = 'data:image/svg+xml;base64,'.base64_encode($svgContent);

            return [
                'qrCode' => $qrCode,
                'plainToken' => $token->plainToken,
                'qrDataUri' => $qrDataUri,
            ];
        });
    }
}
