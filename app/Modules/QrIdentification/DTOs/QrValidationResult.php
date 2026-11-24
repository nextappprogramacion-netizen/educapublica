<?php

namespace App\Modules\QrIdentification\DTOs;

use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\Students\Models\Student;

readonly class QrValidationResult
{
    /**
     * @param  array<string, mixed>|null  $payload
     */
    public function __construct(
        public bool $isValid,
        public ?string $errorMessage = null,
        public ?Student $student = null,
        public ?StudentQrCode $qrCode = null,
        public ?array $payload = null,
    ) {}

    public static function success(Student $student, StudentQrCode $qrCode): self
    {
        $currentEnrollment = $student->currentEnrollment;
        $classroom = $currentEnrollment?->classroom;
        $level = $classroom?->educationalLevel;

        $payload = [
            'student_id' => $student->id,
            'student_code' => $student->code,
            'first_name' => $student->first_name,
            'last_name' => $student->last_name,
            'full_name' => $student->full_name,
            'photo_url' => $student->photo_url,
            'educational_level' => $level?->name,
            'grade' => $classroom?->grade,
            'section' => $classroom?->section,
            'classroom_name' => $classroom?->full_name,
            'qr_code_id' => $qrCode->id,
            'issued_at' => $qrCode->issued_at->toISOString(),
            'expires_at' => $qrCode->expires_at?->toISOString(),
        ];

        return new self(
            isValid: true,
            errorMessage: null,
            student: $student,
            qrCode: $qrCode,
            payload: $payload,
        );
    }

    public static function failure(string $errorMessage, ?Student $student = null, ?StudentQrCode $qrCode = null): self
    {
        return new self(
            isValid: false,
            errorMessage: $errorMessage,
            student: $student,
            qrCode: $qrCode,
        );
    }
}
