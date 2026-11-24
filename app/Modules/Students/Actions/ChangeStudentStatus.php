<?php

namespace App\Modules\Students\Actions;

use App\Models\User;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentStatusLog;
use Illuminate\Support\Facades\DB;

class ChangeStudentStatus
{
    /**
     * Change a student's status and record audit log.
     */
    public function execute(Student $student, StudentStatus|string $newStatus, string $reason, ?User $user = null): Student
    {
        $statusEnum = is_string($newStatus) ? StudentStatus::from($newStatus) : $newStatus;

        return DB::transaction(function () use ($student, $statusEnum, $reason, $user) {
            $previousStatus = $student->status instanceof StudentStatus ? $student->status->value : (string) $student->status;

            if ($previousStatus === $statusEnum->value) {
                return $student;
            }

            $student->update([
                'status' => $statusEnum,
            ]);

            StudentStatusLog::create([
                'student_id' => $student->id,
                'previous_status' => $previousStatus,
                'new_status' => $statusEnum->value,
                'reason' => trim($reason),
                'changed_by' => $user?->id,
            ]);

            return $student;
        });
    }
}
