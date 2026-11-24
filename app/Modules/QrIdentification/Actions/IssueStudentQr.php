<?php

namespace App\Modules\QrIdentification\Actions;

use App\Models\User;
use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\Students\Models\Student;

class IssueStudentQr
{
    public function __construct(
        protected GenerateStudentQr $generateAction
    ) {}

    /**
     * Issue QR code for a student.
     *
     * @return array{qrCode: StudentQrCode, plainToken: string, qrDataUri: string}
     */
    public function execute(Student $student, ?User $user = null): array
    {
        return $this->generateAction->execute($student, $user);
    }
}
