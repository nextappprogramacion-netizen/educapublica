<?php

namespace App\Modules\Students\Actions;

use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Services\StudentService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class CreateStudent
{
    public function __construct(
        protected StudentService $studentService
    ) {}

    /**
     * Create a new student with optional enrollment and photo.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?UploadedFile $photo = null): Student
    {
        return DB::transaction(function () use ($data, $photo) {
            $code = ! empty($data['code']) ? trim($data['code']) : $this->studentService->generateNextCode();

            $photoPath = null;
            if ($photo) {
                $photoPath = $this->studentService->storePhoto($photo);
            }

            $student = Student::create([
                'code' => $code,
                'document_type' => $data['document_type'] ?? null,
                'document_number' => $data['document_number'] ?? null,
                'first_name' => trim($data['first_name']),
                'last_name' => trim($data['last_name']),
                'birth_date' => ! empty($data['birth_date']) ? Carbon::parse($data['birth_date']) : null,
                'gender' => $data['gender'] ?? null,
                'photo_path' => $photoPath,
                'address' => $data['address'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'status' => $data['status'] ?? StudentStatus::Active,
                'guardian_name' => ! empty($data['guardian_name']) ? trim($data['guardian_name']) : null,
                'guardian_relationship' => $data['guardian_relationship'] ?? null,
                'guardian_phone' => ! empty($data['guardian_phone']) ? trim($data['guardian_phone']) : null,
                'guardian_document_number' => ! empty($data['guardian_document_number']) ? trim($data['guardian_document_number']) : null,
                'guardian_email' => ! empty($data['guardian_email']) ? trim($data['guardian_email']) : null,
            ]);

            // Optional initial enrollment
            $classroomId = $data['classroom_id'] ?? null;
            $schoolYearId = $data['school_year_id'] ?? null;

            if ($classroomId) {
                if (! $schoolYearId) {
                    $schoolYearId = SchoolYear::active()->value('id');
                }

                if ($schoolYearId) {
                    StudentEnrollment::create([
                        'student_id' => $student->id,
                        'classroom_id' => $classroomId,
                        'school_year_id' => $schoolYearId,
                        'status' => EnrollmentStatus::Active,
                        'enrolled_at' => ! empty($data['enrolled_at']) ? Carbon::parse($data['enrolled_at']) : Carbon::today(),
                    ]);
                }
            }

            return $student;
        });
    }
}
