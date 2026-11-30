<?php

namespace App\Modules\AttendanceRegister\Services;

use App\Models\User;
use App\Modules\AttendanceRegister\Enums\AttendanceJustificationStatus;
use App\Modules\AttendanceRegister\Enums\AttendanceJustificationType;
use App\Modules\AttendanceRegister\Models\AttendanceJustification;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class AttendanceJustificationService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = AttendanceJustification::query()
            ->with([
                'student.currentEnrollment.classroom.educationalLevel',
                'registrar:id,name',
                'reviewer:id,name',
                'schoolYear:id,name',
            ]);

        if (! empty($filters['school_year_id'])) {
            $query->where('school_year_id', (int) $filters['school_year_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        if (! empty($filters['justification_type'])) {
            $query->where('justification_type', (string) $filters['justification_type']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('end_date', '>=', (string) $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('start_date', '<=', (string) $filters['date_to']);
        }

        if (! empty($filters['classroom_id'])) {
            $classroomId = (int) $filters['classroom_id'];
            $query->whereHas('student.enrollments', function ($q) use ($classroomId, $filters) {
                $q->where('classroom_id', $classroomId);
                if (! empty($filters['school_year_id'])) {
                    $q->where('school_year_id', (int) $filters['school_year_id']);
                }
            });
        }

        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $like = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $query->whereHas('student', function ($q) use ($term, $like) {
                $q->where('code', $like, "%{$term}%")
                    ->orWhere('document_number', $like, "%{$term}%")
                    ->orWhere('first_name', $like, "%{$term}%")
                    ->orWhere('last_name', $like, "%{$term}%");
            });
        }

        return $query
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Create a new absence justification without modifying any original attendance_events.
     *
     * @param  array{
     *     student_id: int,
     *     start_date: string,
     *     end_date: string,
     *     justification_type: string,
     *     reason: string,
     *     description?: string|null,
     *     school_year_id?: int|null
     * }  $data
     */
    public function create(array $data, ?UploadedFile $document, User $actor): AttendanceJustification
    {
        return DB::transaction(function () use ($data, $document, $actor) {
            if ($data['end_date'] < $data['start_date']) {
                throw ValidationException::withMessages([
                    'end_date' => 'La fecha final de la justificación no puede ser anterior a la fecha inicial.',
                ]);
            }

            $hasOverlap = AttendanceJustification::query()
                ->where('student_id', $data['student_id'])
                ->whereIn('status', [
                    AttendanceJustificationStatus::PENDING->value,
                    AttendanceJustificationStatus::APPROVED->value,
                ])
                ->whereDate('start_date', '<=', $data['end_date'])
                ->whereDate('end_date', '>=', $data['start_date'])
                ->lockForUpdate()
                ->exists();

            if ($hasOverlap) {
                throw ValidationException::withMessages([
                    'start_date' => 'El alumno ya cuenta con una justificación pendiente o aprobada que cubre total o parcialmente este rango de fechas.',
                ]);
            }

            $schoolYearId = $data['school_year_id']
                ?? SchoolYear::query()
                    ->whereDate('starts_at', '<=', $data['start_date'])
                    ->whereDate('ends_at', '>=', $data['start_date'])
                    ->orderByDesc('is_active')
                    ->value('id')
                ?? SchoolYear::where('is_active', true)->value('id')
                ?? SchoolYear::where('is_current', true)->value('id');

            $documentPath = null;
            $documentName = null;
            $documentMime = null;

            if ($document) {
                $documentPath = Storage::disk('local')->putFile('attendance-justifications', $document);
                $documentName = $document->getClientOriginalName();
                $documentMime = $document->getClientMimeType();
            }

            return AttendanceJustification::create([
                'student_id' => $data['student_id'],
                'school_year_id' => $schoolYearId,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'justification_type' => AttendanceJustificationType::from($data['justification_type']),
                'reason' => trim($data['reason']),
                'description' => isset($data['description']) ? trim($data['description']) : null,
                'document_path' => $documentPath,
                'document_name' => $documentName,
                'document_mime' => $documentMime,
                'status' => AttendanceJustificationStatus::PENDING,
                'registered_by' => $actor->id,
            ]);
        });
    }

    public function approve(AttendanceJustification $justification, ?string $reviewNotes, User $reviewer): AttendanceJustification
    {
        return DB::transaction(function () use ($justification, $reviewNotes, $reviewer) {
            $locked = AttendanceJustification::whereKey($justification->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== AttendanceJustificationStatus::PENDING) {
                throw new InvalidArgumentException('Solo se pueden aprobar justificaciones en estado PENDIENTE.');
            }

            $locked->update([
                'status' => AttendanceJustificationStatus::APPROVED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_notes' => $reviewNotes !== null ? trim($reviewNotes) : null,
            ]);

            return $locked->refresh();
        });
    }

    public function reject(AttendanceJustification $justification, string $reviewNotes, User $reviewer): AttendanceJustification
    {
        $notes = trim($reviewNotes);
        if ($notes === '') {
            throw new InvalidArgumentException('Debe indicar el motivo del rechazo de la justificación.');
        }

        return DB::transaction(function () use ($justification, $notes, $reviewer) {
            $locked = AttendanceJustification::whereKey($justification->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== AttendanceJustificationStatus::PENDING) {
                throw new InvalidArgumentException('Solo se pueden rechazar justificaciones en estado PENDIENTE.');
            }

            $locked->update([
                'status' => AttendanceJustificationStatus::REJECTED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ]);

            return $locked->refresh();
        });
    }
}
