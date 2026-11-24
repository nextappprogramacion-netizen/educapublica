<?php

namespace App\Modules\Students\Actions;

use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AssignStudentClassroom
{
    /**
     * Assign a student to a classroom for a given school year.
     */
    public function execute(Student $student, int $classroomId, int $schoolYearId, ?string $enrolledAt = null): StudentEnrollment
    {
        return DB::transaction(function () use ($student, $classroomId, $schoolYearId, $enrolledAt) {
            $enrollDate = $enrolledAt ? Carbon::parse($enrolledAt) : Carbon::today();

            // Check if there is an active enrollment for this school year
            $existingActive = StudentEnrollment::where('student_id', $student->id)
                ->where('school_year_id', $schoolYearId)
                ->where('status', EnrollmentStatus::Active)
                ->first();

            if ($existingActive) {
                if ($existingActive->classroom_id === $classroomId) {
                    return $existingActive;
                }

                // Close previous enrollment as TRANSFERRED
                $existingActive->update([
                    'status' => EnrollmentStatus::Transferred,
                    'withdrawn_at' => $enrollDate,
                ]);
            }

            return StudentEnrollment::create([
                'student_id' => $student->id,
                'classroom_id' => $classroomId,
                'school_year_id' => $schoolYearId,
                'status' => EnrollmentStatus::Active,
                'enrolled_at' => $enrollDate,
            ]);
        });
    }
}
