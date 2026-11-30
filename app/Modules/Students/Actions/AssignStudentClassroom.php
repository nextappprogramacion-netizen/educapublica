<?php

namespace App\Modules\Students\Actions;

use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignStudentClassroom
{
    /**
     * Assign a student to a classroom for a given school year.
     */
    public function execute(
        Student $student,
        int $classroomId,
        int $schoolYearId,
        ?string $enrolledAt = null,
        bool $enforceCapacity = true
    ): StudentEnrollment {
        return DB::transaction(function () use ($student, $classroomId, $schoolYearId, $enrolledAt, $enforceCapacity) {
            $classroom = Classroom::findOrFail($classroomId);
            if (! $classroom->is_active) {
                throw ValidationException::withMessages([
                    'classroom_id' => "El aula {$classroom->full_name} se encuentra inactiva y no admite nuevas matrículas.",
                ]);
            }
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
            }

            // Check capacity limit if configured
            if ($enforceCapacity && $classroom->capacity !== null && $classroom->capacity > 0) {
                $currentActiveCount = StudentEnrollment::where('classroom_id', $classroomId)
                    ->where('school_year_id', $schoolYearId)
                    ->where('status', EnrollmentStatus::Active)
                    ->where('student_id', '!=', $student->id)
                    ->count();

                if ($currentActiveCount >= $classroom->capacity) {
                    throw ValidationException::withMessages([
                        'classroom_id' => "El aula {$classroom->full_name} ha alcanzado su aforo máximo permitido ({$classroom->capacity} estudiantes).",
                    ]);
                }
            }

            if ($existingActive) {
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
