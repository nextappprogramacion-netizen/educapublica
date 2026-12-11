<?php

namespace App\Modules\Students\Actions;

use App\Modules\Students\Models\Student;
use App\Modules\Students\Services\StudentService;
use App\Support\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class UpdateStudent
{
    public function __construct(
        protected StudentService $studentService
    ) {}

    /**
     * Update an existing student record.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(Student $student, array $data, ?UploadedFile $photo = null): Student
    {
        return DB::transaction(function () use ($student, $data, $photo) {
            $institutionId = app(TenantContext::class)->idOrFail();
            abort_unless((int) $student->institution_id === $institutionId, 404);
            $photoPath = $student->photo_path;

            if ($photo) {
                // Delete previous photo if it exists
                $this->studentService->deletePhoto($student->photo_path);
                $photoPath = $this->studentService->storePhoto($photo);
            } elseif (! empty($data['remove_photo']) && $data['remove_photo'] === true) {
                $this->studentService->deletePhoto($student->photo_path);
                $photoPath = null;
            }

            $updateData = [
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
                'guardian_name' => ! empty($data['guardian_name']) ? trim($data['guardian_name']) : null,
                'guardian_relationship' => $data['guardian_relationship'] ?? null,
                'guardian_phone' => ! empty($data['guardian_phone']) ? trim($data['guardian_phone']) : null,
                'guardian_document_number' => ! empty($data['guardian_document_number']) ? trim($data['guardian_document_number']) : null,
                'guardian_email' => ! empty($data['guardian_email']) ? trim($data['guardian_email']) : null,
            ];

            // If code is updated explicitly
            if (! empty($data['code'])) {
                $updateData['code'] = trim($data['code']);
            }

            $student->update($updateData);

            return $student;
        });
    }
}
