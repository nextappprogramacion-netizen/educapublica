<?php

namespace App\Modules\Students\Actions;

use App\Models\User;
use App\Modules\QrIdentification\Enums\QrCodeStatus;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentStatusLog;
use App\Support\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ChangeStudentStatus
{
    /**
     * Change a student's status, synchronize active enrollments/QR credentials on withdrawal, and record audit log.
     */
    public function execute(Student $student, StudentStatus|string $newStatus, string $reason, ?User $user = null): Student
    {
        $statusEnum = is_string($newStatus) ? StudentStatus::from($newStatus) : $newStatus;

        return DB::transaction(function () use ($student, $statusEnum, $reason, $user) {
            $institutionId = app(TenantContext::class)->idOrFail();
            abort_unless((int) $student->institution_id === $institutionId, 404);
            $previousStatus = $student->status instanceof StudentStatus ? $student->status->value : (string) $student->status;
            $cleanReason = trim($reason);

            if ($previousStatus === $statusEnum->value) {
                return $student;
            }

            $student->update([
                'status' => $statusEnum,
            ]);

            // When a student is permanently WITHDRAWN, release classroom capacity and revoke active QR credentials
            if ($statusEnum === StudentStatus::Withdrawn) {
                $todayLima = Carbon::now('America/Lima')->toDateString();

                StudentEnrollment::where('institution_id', $institutionId)->where('student_id', $student->id)
                    ->where('status', EnrollmentStatus::Active)
                    ->update([
                        'status' => EnrollmentStatus::Withdrawn,
                        'withdrawn_at' => $todayLima,
                    ]);

                $student->qrCodes()
                    ->where(function ($query) use ($institutionId) {
                        $query->where('institution_id', $institutionId)
                            ->orWhereNull('institution_id');
                    })
                    ->where('status', QrCodeStatus::ACTIVE->value)
                    ->update([
                        'status' => QrCodeStatus::REVOKED->value,
                        'revoked_at' => now(),
                        'revoked_by' => $user?->id,
                        'revocation_reason' => "Retiro institucional del estudiante: {$cleanReason}",
                    ]);
            }

            $log = new StudentStatusLog([
                'student_id' => $student->id,
                'previous_status' => $previousStatus,
                'new_status' => $statusEnum->value,
                'reason' => $cleanReason,
                'changed_by' => $user?->id,
            ]);
            $log->forceFill(['institution_id' => $institutionId]);
            $log->save();

            return $student;
        });
    }
}
