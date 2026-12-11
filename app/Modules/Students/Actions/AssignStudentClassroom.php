<?php

namespace App\Modules\Students\Actions;

use App\Modules\InstitutionalManagement\Enums\SchoolYearStatus;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Support\Tenancy\TenantContext;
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
        $institutionId = app(TenantContext::class)->idOrFail();
        abort_unless((int) $student->institution_id === $institutionId, 404);

        return DB::transaction(function () use ($student, $classroomId, $schoolYearId, $enrolledAt, $enforceCapacity, $institutionId) {
            $schoolYear = SchoolYear::where('institution_id', $institutionId)
                ->findOrFail($schoolYearId);
            if ($schoolYear->status === SchoolYearStatus::CLOSED || $schoolYear->status === SchoolYearStatus::ARCHIVED) {
                throw ValidationException::withMessages([
                    'school_year_id' => "No se pueden registrar matrículas ni traslados en un año escolar en estado {$schoolYear->status->label()}.",
                ]);
            }

            $classroom = Classroom::where('institution_id', $institutionId)
                ->lockForUpdate()
                ->findOrFail($classroomId);
            if (! $classroom->is_active) {
                throw ValidationException::withMessages([
                    'classroom_id' => "El aula {$classroom->full_name} se encuentra inactiva y no admite nuevas matrículas.",
                ]);
            }

            if ($enrolledAt !== null && Carbon::parse($enrolledAt)->toDateString() > $schoolYear->ends_at->toDateString()) {
                throw ValidationException::withMessages([
                    'enrolled_at' => 'La fecha de matrícula no puede ser posterior al fin del año escolar.',
                ]);
            }

            $enrollDate = $enrolledAt ? Carbon::parse($enrolledAt) : Carbon::today();

            // Check if there is an active enrollment for this school year
            $existingActive = StudentEnrollment::where('institution_id', $institutionId)
                ->where('student_id', $student->id)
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
                $currentActiveCount = StudentEnrollment::where('institution_id', $institutionId)
                    ->where('classroom_id', $classroomId)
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

            $enrollment = new StudentEnrollment([
                'student_id' => $student->id,
                'classroom_id' => $classroomId,
                'school_year_id' => $schoolYearId,
                'status' => EnrollmentStatus::Active,
                'enrolled_at' => $enrollDate,
            ]);
            $enrollment->forceFill(['institution_id' => $institutionId]);
            $enrollment->save();

            return $enrollment;
        });
    }
}
