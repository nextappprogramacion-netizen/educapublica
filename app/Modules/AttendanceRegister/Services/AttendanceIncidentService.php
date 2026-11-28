<?php

namespace App\Modules\AttendanceRegister\Services;

use App\Models\User;
use App\Modules\AttendanceRegister\Enums\AttendanceIncidentStatus;
use App\Modules\AttendanceRegister\Enums\AttendanceIncidentType;
use App\Modules\AttendanceRegister\Models\AttendanceIncident;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class AttendanceIncidentService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = AttendanceIncident::query()
            ->with([
                'student.currentEnrollment.classroom.educationalLevel',
                'reporter:id,name',
                'resolver:id,name',
                'schoolYear:id,name',
            ]);

        if (! empty($filters['school_year_id'])) {
            $query->where('school_year_id', (int) $filters['school_year_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('incident_date', '>=', (string) $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('incident_date', '<=', (string) $filters['date_to']);
        }

        if (! empty($filters['incident_type'])) {
            $query->where('incident_type', (string) $filters['incident_type']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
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
            ->orderByDesc('incident_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array{
     *     student_id: int,
     *     incident_date: string,
     *     incident_type: string,
     *     description: string,
     *     attendance_event_id?: int|null,
     *     school_year_id?: int|null
     * }  $data
     */
    public function create(array $data, User $actor): AttendanceIncident
    {
        $schoolYearId = $data['school_year_id']
            ?? SchoolYear::where('is_active', true)->value('id')
            ?? SchoolYear::where('is_current', true)->value('id');

        return AttendanceIncident::create([
            'student_id' => $data['student_id'],
            'attendance_event_id' => $data['attendance_event_id'] ?? null,
            'school_year_id' => $schoolYearId,
            'incident_date' => $data['incident_date'],
            'incident_type' => AttendanceIncidentType::from($data['incident_type']),
            'status' => AttendanceIncidentStatus::OPEN,
            'description' => trim($data['description']),
            'reported_by' => $actor->id,
        ]);
    }

    public function updateStatus(
        AttendanceIncident $incident,
        AttendanceIncidentStatus $status,
        ?string $resolutionNotes,
        User $actor
    ): AttendanceIncident {
        $isTerminal = in_array($status, [
            AttendanceIncidentStatus::RESOLVED,
            AttendanceIncidentStatus::DISMISSED,
        ], true);

        $incident->update([
            'status' => $status,
            'resolution_notes' => $resolutionNotes !== null ? trim($resolutionNotes) : $incident->resolution_notes,
            'resolved_by' => $isTerminal ? $actor->id : null,
            'resolved_at' => $isTerminal ? now() : null,
        ]);

        return $incident->refresh();
    }
}
