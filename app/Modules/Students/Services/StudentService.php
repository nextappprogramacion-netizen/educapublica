<?php

namespace App\Modules\Students\Services;

use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StudentService
{
    /**
     * Generate a unique student code e.g. ALU-2026-00001 safely.
     */
    public function generateNextCode(?int $year = null, ?int $institutionId = null): string
    {
        $institutionId ??= app(TenantContext::class)->id();
        $year = $year ?? (int) date('Y');
        $prefix = "ALU-{$year}-";

        return DB::transaction(function () use ($prefix, $institutionId) {
            $students = Student::withTrashed()
                ->when($institutionId !== null, fn ($q) => $q->where('institution_id', $institutionId));
            $latestStudent = (clone $students)
                ->where('code', 'LIKE', "{$prefix}%")
                ->orderByRaw('LENGTH(code) DESC')
                ->orderBy('code', 'DESC')
                ->lockForUpdate()
                ->first();

            $nextNumber = 1;
            if ($latestStudent) {
                $lastSequence = (int) substr($latestStudent->code, strlen($prefix));
                $nextNumber = $lastSequence + 1;
            }

            $code = sprintf('%s%05d', $prefix, $nextNumber);

            // Double check safety
            while ((clone $students)->where('code', $code)->exists()) {
                $nextNumber++;
                $code = sprintf('%s%05d', $prefix, $nextNumber);
            }

            return $code;
        });
    }

    /**
     * Get paginated students with relations, search, and filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function getPaginatedStudents(array $filters = [], int $perPage = 15, ?int $institutionId = null): LengthAwarePaginator
    {
        $institutionId ??= app(TenantContext::class)->idOrFail();
        $page = $this->searchStudents($filters, $institutionId)
            ->with(['activeQrCode' => fn ($q) => $q->where('institution_id', $institutionId)->select('id', 'student_id', 'status', 'issued_at')])
            ->paginate($perPage)->withQueryString();
        $this->loadDirectoryEnrollments($page->getCollection(), $institutionId);

        return $page;
    }

    public function searchStudents(array $filters, int $institutionId, bool $includePastEnrollments = false): Builder
    {
        $query = Student::where('institution_id', $institutionId);

        // General search or specific search
        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->whereLike('code', "%{$search}%")
                    ->orWhereLike('document_number', "%{$search}%")
                    ->orWhereLike('first_name', "%{$search}%")
                    ->orWhereLike('last_name', "%{$search}%")
                    ->orWhereLike(DB::raw("last_name || ' ' || first_name"), "%{$search}%")
                    ->orWhereLike(DB::raw("first_name || ' ' || last_name"), "%{$search}%");
            });
        }

        if (! empty($filters['code'])) {
            $query->whereLike('code', "%{$filters['code']}%");
        }

        if (! empty($filters['document_number'])) {
            $query->whereLike('document_number', "%{$filters['document_number']}%");
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['observed']) && filter_var($filters['observed'], FILTER_VALIDATE_BOOLEAN)) {
            $schoolYearId = ! empty($filters['school_year_id']) ? (int) $filters['school_year_id'] : null;
            $query->where(function ($oq) use ($schoolYearId, $institutionId) {
                $oq->whereNull('document_number')
                    ->orWhere('document_number', '')
                    ->orWhere('status', '!=', StudentStatus::Active->value)
                    ->orWhereDoesntHave('enrollments', function ($eq) use ($schoolYearId, $institutionId) {
                        $eq->where('institution_id', $institutionId)->where('status', EnrollmentStatus::Active->value);
                        if ($schoolYearId !== null) {
                            $eq->where('school_year_id', $schoolYearId);
                        }
                    });
            });
        }

        // Filtering by educational level, shift, grade, section, classroom, school year
        $shiftFilter = $filters['school_shift_id'] ?? $filters['shift_id'] ?? null;

        if (! empty($filters['educational_level_id']) || ! empty($filters['classroom_id']) || ! empty($filters['school_year_id']) || ! empty($filters['grade']) || ! empty($filters['section']) || ! empty($shiftFilter)) {
            $query->whereHas('enrollments', function ($eq) use ($filters, $shiftFilter, $institutionId, $includePastEnrollments) {
                $eq->where('institution_id', $institutionId);
                if (! empty($filters['school_year_id'])) {
                    $eq->where('school_year_id', $filters['school_year_id']);
                } elseif (! $includePastEnrollments) {
                    $eq->where('status', 'ACTIVE');
                }
                if (! empty($filters['classroom_id'])) {
                    $eq->where('classroom_id', $filters['classroom_id']);
                }
                if (! empty($filters['educational_level_id']) || ! empty($filters['grade']) || ! empty($filters['section']) || ! empty($shiftFilter)) {
                    $eq->whereHas('classroom', function ($cq) use ($filters, $shiftFilter, $institutionId) {
                        $cq->where('institution_id', $institutionId);
                        if (! empty($filters['educational_level_id'])) {
                            $cq->where('educational_level_id', $filters['educational_level_id']);
                        }
                        if (! empty($shiftFilter)) {
                            $cq->where('school_shift_id', (int) $shiftFilter);
                        }
                        if (! empty($filters['grade'])) {
                            $cq->where('grade', $filters['grade']);
                        }
                        if (! empty($filters['section'])) {
                            $cq->where('section', $filters['section']);
                        }
                    });
                }
            });
        }

        return $query->orderBy('last_name', 'ASC')
            ->orderBy('first_name', 'ASC');
    }

    public function loadDirectoryEnrollments(Collection $students, int $institutionId, bool $includeHistory = false): void
    {
        $activeYearId = SchoolYear::where('institution_id', $institutionId)->where('is_active', true)->value('id');
        $owned = fn ($q) => $q->where('institution_id', $institutionId);
        $enrollments = StudentEnrollment::where('institution_id', $institutionId)
            ->whereIn('student_id', $students->pluck('id'))
            ->with(['classroom' => $owned, 'classroom.educationalLevel' => $owned, 'classroom.shift' => $owned, 'schoolYear' => $owned])
            ->when(! $includeHistory, fn ($q) => $q->where('status', EnrollmentStatus::Active->value)
                ->when($activeYearId, fn ($q) => $q->where('school_year_id', $activeYearId)))
            ->orderByDesc('enrolled_at')->get()->groupBy('student_id');

        foreach ($students as $student) {
            $history = $enrollments->get($student->id, collect());
            $current = $history->filter(fn ($row) => $row->status === EnrollmentStatus::Active
                && (! $activeYearId || $row->school_year_id == $activeYearId))->sortByDesc('id')->first();
            $student->setRelation('currentEnrollment', $current);
            if ($includeHistory) {
                $student->setRelation('enrollments', $history);
            }
        }
    }

    /**
     * Store student photo securely.
     */
    public function storePhoto(UploadedFile $file): string
    {
        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = Str::uuid()->toString().'.'.$extension;
        $institutionId = app(TenantContext::class)->id();
        $directory = $institutionId !== null
            ? "institutions/{$institutionId}/students"
            : 'students';

        return $file->storeAs($directory, $filename, 'public');
    }

    /**
     * Delete student photo from public storage.
     */
    public function deletePhoto(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Form and filter data needed by frontend.
     *
     * @return array<string, mixed>
     */
    public function getFormData(?int $institutionId = null): array
    {
        $institutionId ??= app(TenantContext::class)->idOrFail();
        $activeYear = SchoolYear::where('institution_id', $institutionId)->active()->first();
        $schoolYears = SchoolYear::where('institution_id', $institutionId)->orderByDesc('name')->get();
        $shifts = SchoolShift::where('institution_id', $institutionId)->where('is_active', true)
            ->orderBy('start_time')
            ->get(['id', 'name', 'code', 'start_time', 'end_time']);
        $levels = EducationalLevel::where('institution_id', $institutionId)->where('is_active', true)
            ->with(['classrooms' => function ($q) use ($institutionId) {
                $q->where('institution_id', $institutionId)->with(['shift' => fn ($shift) => $shift->where('institution_id', $institutionId)->select('id', 'name', 'code', 'start_time', 'end_time')])
                    ->where('is_active', true)
                    ->orderBy('grade')
                    ->orderBy('section');
            }])
            ->get();

        return [
            'active_year' => $activeYear,
            'school_years' => $schoolYears,
            'shifts' => $shifts,
            'educational_levels' => $levels,
        ];
    }

    /**
     * Compute real-time KPI statistics for the students directory.
     *
     * @return array<string, mixed>
     */
    public function getDirectoryStats(?int $schoolYearId = null, ?int $institutionId = null): array
    {
        $institutionId ??= app(TenantContext::class)->idOrFail();
        $targetYear = $schoolYearId
            ? SchoolYear::where('institution_id', $institutionId)->find($schoolYearId)
            : (SchoolYear::where('institution_id', $institutionId)->where('is_current', true)->first() ?? SchoolYear::where('institution_id', $institutionId)->active()->first());

        $targetYearId = $targetYear?->id;

        $totalStudents = Student::where('institution_id', $institutionId)->count();
        $activeStudents = Student::where('institution_id', $institutionId)->where('status', StudentStatus::Active->value)->count();

        $totalCapacity = (int) Classroom::where('institution_id', $institutionId)->where('is_active', true)->sum('capacity');

        $enrollmentBase = StudentEnrollment::where('student_enrollments.institution_id', $institutionId)
            ->where('status', EnrollmentStatus::Active->value)
            ->when($targetYearId !== null, fn ($q) => $q->where('school_year_id', $targetYearId));

        $totalEnrolled = (clone $enrollmentBase)->count();
        $occupancyPct = $totalCapacity > 0
            ? round(($totalEnrolled / $totalCapacity) * 100, 1)
            : 0.0;
        $freeVacancies = max(0, $totalCapacity - $totalEnrolled);

        $byLevelRaw = StudentEnrollment::where('student_enrollments.institution_id', $institutionId)
            ->join('classrooms', 'student_enrollments.classroom_id', '=', 'classrooms.id')
            ->where('classrooms.institution_id', $institutionId)
            ->where('student_enrollments.status', EnrollmentStatus::Active->value)
            ->when($targetYearId !== null, fn ($q) => $q->where('student_enrollments.school_year_id', $targetYearId))
            ->selectRaw('classrooms.educational_level_id, COUNT(DISTINCT student_enrollments.student_id) as total')
            ->groupBy('classrooms.educational_level_id')
            ->pluck('total', 'classrooms.educational_level_id');

        $byLevel = [];
        foreach ($byLevelRaw as $levelId => $count) {
            $byLevel[(string) $levelId] = (int) $count;
        }

        $femaleCount = Student::where('institution_id', $institutionId)->whereIn('gender', ['FEMALE', 'FEMENINO', 'F'])->count();
        $maleCount = Student::where('institution_id', $institutionId)->whereIn('gender', ['MALE', 'MASCULINO', 'M'])->count();
        $genderKnownTotal = $femaleCount + $maleCount;
        $femalePct = $genderKnownTotal > 0 ? (int) round(($femaleCount / $genderKnownTotal) * 100) : 0;
        $malePct = $genderKnownTotal > 0 ? 100 - $femalePct : 0;

        $validatedCount = Student::where('institution_id', $institutionId)
            ->where('status', StudentStatus::Active->value)
            ->whereNotNull('document_number')
            ->where('document_number', '!=', '')
            ->whereHas('enrollments', function ($eq) use ($targetYearId, $institutionId) {
                $eq->where('institution_id', $institutionId)->where('status', EnrollmentStatus::Active->value);
                if ($targetYearId !== null) {
                    $eq->where('school_year_id', $targetYearId);
                }
            })
            ->count();

        $observedCount = max(0, $totalStudents - $validatedCount);
        $validatedPct = $totalStudents > 0
            ? round(($validatedCount / $totalStudents) * 100, 1)
            : 0.0;

        $entryEventsQuery = AttendanceEvent::where('institution_id', $institutionId)
            ->valid()
            ->where('event_type', AttendanceEventType::ENTRY->value)
            ->when($targetYear !== null, function ($q) use ($targetYear) {
                $q->whereBetween('occurred_at', [
                    $targetYear->starts_at->startOfDay(),
                    $targetYear->ends_at->endOfDay(),
                ]);
            });

        $attendanceEventsCount = (clone $entryEventsQuery)->count();
        $attendancePct = null;
        if ($attendanceEventsCount > 0 && $totalEnrolled > 0) {
            $distinctDates = (clone $entryEventsQuery)
                ->selectRaw('COUNT(DISTINCT DATE(occurred_at)) as days_count')
                ->value('days_count');
            $days = max(1, (int) $distinctDates);
            $attendancePct = min(100.0, round(($attendanceEventsCount / ($totalEnrolled * $days)) * 100, 1));
        }

        return [
            'active_year_name' => $targetYear?->name ?? now()->format('Y'),
            'total_students' => $totalStudents,
            'active_students' => $activeStudents,
            'total_enrolled' => $totalEnrolled,
            'total_capacity' => $totalCapacity,
            'occupancy_pct' => $occupancyPct,
            'free_vacancies' => $freeVacancies,
            'by_level' => $byLevel,
            'female_count' => $femaleCount,
            'male_count' => $maleCount,
            'female_pct' => $femalePct,
            'male_pct' => $malePct,
            'validated_count' => $validatedCount,
            'observed_count' => $observedCount,
            'validated_pct' => $validatedPct,
            'attendance_pct' => $attendancePct,
            'attendance_events_count' => $attendanceEventsCount,
        ];
    }
}
