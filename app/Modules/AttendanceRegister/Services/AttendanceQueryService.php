<?php

namespace App\Modules\AttendanceRegister\Services;

use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Enums\AttendanceScheduleStatus;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\AttendanceRegister\Enums\AttendanceIncidentStatus;
use App\Modules\AttendanceRegister\Enums\AttendanceJustificationStatus;
use App\Modules\AttendanceRegister\Enums\DailyAttendanceStatus;
use App\Modules\AttendanceRegister\Models\AttendanceIncident;
use App\Modules\AttendanceRegister\Models\AttendanceJustification;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolCalendarEvent;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceQueryService
{
    public function resolveSchoolYear(?int $schoolYearId = null, ?string $dateLima = null): ?SchoolYear
    {
        if ($schoolYearId) {
            return SchoolYear::find($schoolYearId);
        }

        if ($dateLima) {
            $containingYear = SchoolYear::query()
                ->whereDate('starts_at', '<=', $dateLima)
                ->whereDate('ends_at', '>=', $dateLima)
                ->orderByDesc('is_active')
                ->orderByDesc('starts_at')
                ->first();

            if ($containingYear) {
                return $containingYear;
            }

            $yearPrefix = substr($dateLima, 0, 4);
            $sameCalendarYear = SchoolYear::query()
                ->whereDate('starts_at', '>=', "{$yearPrefix}-01-01")
                ->whereDate('starts_at', '<=', "{$yearPrefix}-12-31")
                ->first();

            if ($sameCalendarYear) {
                return $sameCalendarYear;
            }
        }

        return SchoolYear::where('is_active', true)->first()
            ?? SchoolYear::where('is_current', true)->first()
            ?? SchoolYear::orderByDesc('starts_at')->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function getFilterCatalogs(?SchoolYear $selectedYear = null): array
    {
        return [
            'schoolYears' => SchoolYear::orderByDesc('starts_at')->get(['id', 'name', 'starts_at', 'ends_at', 'is_active', 'is_current']),
            'selectedYear' => $selectedYear,
            'levels' => EducationalLevel::where('is_active', true)->orderBy('id')->get(['id', 'name', 'code']),
            'classrooms' => Classroom::with(['educationalLevel:id,name,code', 'shift:id,name,start_time,end_time'])
                ->where('is_active', true)
                ->orderBy('educational_level_id')
                ->orderBy('grade')
                ->orderBy('section')
                ->get(['id', 'educational_level_id', 'school_shift_id', 'grade', 'section', 'capacity']),
            'shifts' => SchoolShift::where('is_active', true)->orderBy('start_time')->get(['id', 'name', 'code', 'start_time', 'end_time']),
        ];
    }

    /**
     * Check whether a Lima calendar date is a school day for the given SchoolYear,
     * returning [bool $isSchoolDay, ?string $nonSchoolReason].
     *
     * @return array{is_school_day: bool, reason: string|null}
     */
    public function evaluateCalendarDate(string $dateLima, ?SchoolYear $schoolYear): array
    {
        $carbon = Carbon::parse($dateLima, 'America/Lima');

        if ($carbon->isWeekend()) {
            return ['is_school_day' => false, 'reason' => 'Fin de semana'];
        }

        if (! $schoolYear) {
            return ['is_school_day' => false, 'reason' => 'Sin año escolar configurado'];
        }

        if ($dateLima < $schoolYear->starts_at->toDateString() || $dateLima > $schoolYear->ends_at->toDateString()) {
            return ['is_school_day' => false, 'reason' => 'Fuera del periodo lectivo'];
        }

        $holiday = SchoolCalendarEvent::query()
            ->active()
            ->where('affects_attendance', true)
            ->whereDate('start_date', '<=', $dateLima)
            ->whereDate('end_date', '>=', $dateLima)
            ->whereHas('calendar', fn ($q) => $q->where('school_year_id', $schoolYear->id)->where('status', 'ACTIVE'))
            ->first();

        if ($holiday) {
            return ['is_school_day' => false, 'reason' => $holiday->title];
        }

        return ['is_school_day' => true, 'reason' => null];
    }

    /**
     * Load effective enrollments for a school year and target date, respecting section transfers and withdrawals.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, StudentEnrollment>
     */
    public function getEffectiveEnrollments(?SchoolYear $schoolYear, array $filters, ?string $targetDate = null): Collection
    {
        if (! $schoolYear) {
            return collect();
        }

        $query = StudentEnrollment::query()
            ->with([
                'student',
                'classroom.educationalLevel',
                'classroom.shift',
                'schoolYear',
            ])
            ->where('school_year_id', $schoolYear->id)
            ->whereHas('student');

        if ($targetDate) {
            $yearEndStr = $schoolYear->ends_at?->toDateString();

            $query->where(function ($q) {
                $q->where('status', '!=', EnrollmentStatus::Withdrawn->value)
                    ->orWhereNotNull('withdrawn_at');
            })->where(function ($q) use ($targetDate) {
                $q->whereNull('enrolled_at')->orWhereDate('enrolled_at', '<=', $targetDate);
            })->where(function ($q) use ($targetDate, $yearEndStr) {
                $q->whereNull('withdrawn_at');
                if ($yearEndStr !== null && $targetDate === $yearEndStr) {
                    $q->orWhereDate('withdrawn_at', '>=', $targetDate);
                } else {
                    $q->orWhereDate('withdrawn_at', '>', $targetDate);
                }
            });
        } else {
            $query->where('status', EnrollmentStatus::Active);
        }

        if (! empty($filters['student_id'])) {
            $query->where('student_id', (int) $filters['student_id']);
        }

        if (! empty($filters['code'])) {
            $code = mb_strtoupper(trim((string) $filters['code']), 'UTF-8');
            $query->whereHas('student', fn ($sq) => $sq->where('code', $code));
        }

        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $like = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $query->whereHas('student', function ($sq) use ($term, $like) {
                $sq->where('code', $like, "%{$term}%")
                    ->orWhere('document_number', $like, "%{$term}%")
                    ->orWhere('first_name', $like, "%{$term}%")
                    ->orWhere('last_name', $like, "%{$term}%");
            });
        }

        if (! empty($filters['classroom_id']) || ! empty($filters['educational_level_id']) || ! empty($filters['grade']) || ! empty($filters['section']) || ! empty($filters['shift_id'])) {
            $query->whereHas('classroom', function ($cq) use ($filters) {
                if (! empty($filters['classroom_id'])) {
                    $cq->where('id', (int) $filters['classroom_id']);
                }
                if (! empty($filters['educational_level_id'])) {
                    $cq->where('educational_level_id', (int) $filters['educational_level_id']);
                }
                if (! empty($filters['grade'])) {
                    $cq->where('grade', mb_strtoupper(trim((string) $filters['grade']), 'UTF-8'));
                }
                if (! empty($filters['section'])) {
                    $cq->where('section', mb_strtoupper(trim((string) $filters['section']), 'UTF-8'));
                }
                if (! empty($filters['shift_id'])) {
                    $cq->where('school_shift_id', (int) $filters['shift_id']);
                }
            });
        }

        $all = $query->orderByDesc('enrolled_at')->orderByDesc('id')->get();

        // Deduplicate per student: prefer ACTIVE enrollment or the latest effective enrollment on that date
        return $all
            ->groupBy('student_id')
            ->map(function (Collection $group): StudentEnrollment {
                $active = $group->first(fn (StudentEnrollment $e) => $e->status === EnrollmentStatus::Active);

                return $active ?? $group->first();
            })
            ->sortBy(fn (StudentEnrollment $e) => ($e->student?->last_name ?? '').' '.($e->student?->first_name ?? ''))
            ->values();
    }

    /**
     * Compute all daily attendance rows for a target Lima date and optional filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     date: string,
     *     is_school_day: bool,
     *     non_school_reason: string|null,
     *     rows: Collection<int, array<string, mixed>>
     * }
     */
    public function computeDailyRows(string $dateLima, ?SchoolYear $schoolYear, array $filters = []): array
    {
        $calendarEval = $this->evaluateCalendarDate($dateLima, $schoolYear);
        $enrollments = $this->getEffectiveEnrollments($schoolYear, $filters, $dateLima);

        if ($enrollments->isEmpty()) {
            return [
                'date' => $dateLima,
                'is_school_day' => $calendarEval['is_school_day'],
                'non_school_reason' => $calendarEval['reason'],
                'rows' => collect(),
            ];
        }

        $studentIds = $enrollments->pluck('student_id')->all();
        $eventsByStudent = $this->fetchValidEventsForDate($studentIds, $dateLima);

        $justificationsByStudent = AttendanceJustification::query()
            ->whereIn('student_id', $studentIds)
            ->whereDate('start_date', '<=', $dateLima)
            ->whereDate('end_date', '>=', $dateLima)
            ->whereIn('status', [
                AttendanceJustificationStatus::APPROVED->value,
                AttendanceJustificationStatus::PENDING->value,
            ])
            ->orderByRaw("CASE WHEN status = 'APPROVED' THEN 0 ELSE 1 END")
            ->get()
            ->groupBy('student_id');

        $incidentsByStudent = AttendanceIncident::query()
            ->whereIn('student_id', $studentIds)
            ->whereDate('incident_date', $dateLima)
            ->get()
            ->groupBy('student_id');

        $institution = Institution::current();
        $nowLima = Carbon::now('America/Lima');
        $todayLima = $nowLima->toDateString();

        $rows = $enrollments->map(function (StudentEnrollment $enrollment) use (
            $dateLima,
            $todayLima,
            $nowLima,
            $calendarEval,
            $eventsByStudent,
            $justificationsByStudent,
            $incidentsByStudent,
            $institution
        ): array {
            $student = $enrollment->student;
            $classroom = $enrollment->classroom;
            $level = $classroom?->educationalLevel;
            $shift = $classroom?->shift;

            /** @var Collection<int, AttendanceEvent> $events */
            $events = $eventsByStudent->get($student->id, collect());
            /** @var Collection<int, AttendanceJustification> $justifications */
            $justifications = $justificationsByStudent->get($student->id, collect());
            /** @var Collection<int, AttendanceIncident> $incidents */
            $incidents = $incidentsByStudent->get($student->id, collect());

            $firstEntry = $events->first(fn (AttendanceEvent $e) => $e->event_type === AttendanceEventType::ENTRY);
            $lastExit = $events->reverse()->first(fn (AttendanceEvent $e) => $e->event_type === AttendanceEventType::EXIT);
            $lastValid = $events->last();

            $approvedJustification = $justifications->first(
                fn (AttendanceJustification $j) => $j->status === AttendanceJustificationStatus::APPROVED
            );
            $pendingJustification = $justifications->first(
                fn (AttendanceJustification $j) => $j->status === AttendanceJustificationStatus::PENDING
            );
            $openIncident = $incidents->first(
                fn (AttendanceIncident $i) => in_array($i->status, [
                    AttendanceIncidentStatus::OPEN,
                    AttendanceIncidentStatus::UNDER_REVIEW,
                ], true)
            );

            $presenceState = 'OUTSIDE';
            if ($lastValid && $lastValid->event_type === AttendanceEventType::ENTRY && ! $lastValid->is_unclosed && $dateLima === $todayLima) {
                $presenceState = 'INSIDE';
            } elseif ($lastExit) {
                $presenceState = 'LEFT';
            }

            // Calculate daily attendance classification
            $status = $this->determineDailyStatus(
                dateLima: $dateLima,
                todayLima: $todayLima,
                nowLima: $nowLima,
                isSchoolDay: $calendarEval['is_school_day'],
                firstEntry: $firstEntry,
                lastExit: $lastExit,
                lastValid: $lastValid,
                shift: $shift,
                institution: $institution,
                hasApprovedJustification: $approvedJustification !== null,
                hasPendingReviewItem: $pendingJustification !== null || $openIncident !== null
            );

            $observations = [];
            if ($firstEntry && $firstEntry->schedule_status === AttendanceScheduleStatus::TARDY) {
                $observations[] = "Tardanza (+{$firstEntry->minutes_late} min)";
            }
            if ($firstEntry && $firstEntry->is_unclosed) {
                $observations[] = 'Ingreso sin salida registrada';
            }
            if ($approvedJustification) {
                $observations[] = 'Justificado: '.$approvedJustification->justification_type->label();
            } elseif ($pendingJustification) {
                $observations[] = 'Justificación en revisión';
            }
            foreach ($incidents as $inc) {
                $observations[] = $inc->incident_type->label();
            }

            return [
                'student_id' => $student->id,
                'student_code' => $student->code,
                'full_name' => $student->full_name,
                'last_name' => $student->last_name,
                'first_name' => $student->first_name,
                'photo_url' => $student->photo_url,
                'level_id' => $level?->id,
                'level_name' => $level?->name ?? '—',
                'classroom_id' => $classroom?->id,
                'classroom_name' => $classroom?->full_name ?? '—',
                'grade' => $classroom?->grade ?? '—',
                'section' => $classroom?->section ?? '—',
                'shift_id' => $shift?->id,
                'shift_name' => $shift?->name ?? '—',
                'entry_time' => $firstEntry
                    ? $firstEntry->occurred_at->copy()->setTimezone('America/Lima')->format('H:i:s')
                    : null,
                'exit_time' => $lastExit
                    ? $lastExit->occurred_at->copy()->setTimezone('America/Lima')->format('H:i:s')
                    : null,
                'minutes_late' => $firstEntry?->minutes_late ?? 0,
                'is_tardy' => $firstEntry?->schedule_status === AttendanceScheduleStatus::TARDY,
                'has_entry' => $firstEntry !== null,
                'has_exit' => $lastExit !== null,
                'presence_state' => $presenceState,
                'attendance_status' => $status->value,
                'attendance_status_label' => $status->label(),
                'incidents_count' => $incidents->count(),
                'incident_types' => $incidents->map(fn (AttendanceIncident $i) => $i->incident_type->value)->unique()->values()->all(),
                'observations' => implode(' · ', array_unique($observations)),
            ];
        });

        // Apply post-calculation filters (attendance_status, incident_type)
        if (! empty($filters['attendance_status'])) {
            $targetStatus = (string) $filters['attendance_status'];
            $rows = $rows->filter(function (array $r) use ($targetStatus): bool {
                if ($targetStatus === 'PRESENT') {
                    return in_array($r['attendance_status'], ['PRESENT', 'INSIDE', 'LEFT'], true);
                }

                return $r['attendance_status'] === $targetStatus;
            })->values();
        }

        if (! empty($filters['incident_type'])) {
            $targetInc = (string) $filters['incident_type'];
            $rows = $rows->filter(fn (array $r) => in_array($targetInc, $r['incident_types'], true))->values();
        }

        // Apply optional column sorting
        $sortBy = $filters['sort_by'] ?? 'student';
        $sortDir = ($filters['sort_dir'] ?? 'asc') === 'desc';

        $rows = match ($sortBy) {
            'code' => $rows->sortBy('student_code', SORT_NATURAL, $sortDir)->values(),
            'entry_time' => $rows->sortBy(fn ($r) => $r['entry_time'] ?? '99:99:99', SORT_REGULAR, $sortDir)->values(),
            'status' => $rows->sortBy('attendance_status', SORT_REGULAR, $sortDir)->values(),
            default => $rows->sortBy(fn ($r) => $r['last_name'].' '.$r['first_name'], SORT_NATURAL | SORT_FLAG_CASE, $sortDir)->values(),
        };

        return [
            'date' => $dateLima,
            'is_school_day' => $calendarEval['is_school_day'],
            'non_school_reason' => $calendarEval['reason'],
            'rows' => $rows,
        ];
    }

    /**
     * Paginated daily attendance register for the Daily view.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getPaginatedDailyRegister(array $filters, int $perPage = 20, int $page = 1): array
    {
        $dateLima = ! empty($filters['date'])
            ? Carbon::parse((string) $filters['date'], 'America/Lima')->toDateString()
            : Carbon::now('America/Lima')->toDateString();

        $schoolYear = $this->resolveSchoolYear(
            isset($filters['school_year_id']) ? (int) $filters['school_year_id'] : null,
            $dateLima
        );
        $computed = $this->computeDailyRows($dateLima, $schoolYear, $filters);
        $rows = $computed['rows'];

        $total = $rows->count();
        $items = $rows->forPage($page, $perPage)->values();

        $paginator = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );

        return [
            'date' => $dateLima,
            'is_school_day' => $computed['is_school_day'],
            'non_school_reason' => $computed['non_school_reason'],
            'records' => $paginator,
            'summary' => $this->summarizeDailyRows($rows),
            'catalogs' => $this->getFilterCatalogs($schoolYear),
        ];
    }

    /**
     * Dashboard KPIs, hourly chart, level breakdown, classroom breakdown, and latest movements.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getDashboardData(array $filters = []): array
    {
        $dateLima = ! empty($filters['date'])
            ? Carbon::parse((string) $filters['date'], 'America/Lima')->toDateString()
            : Carbon::now('America/Lima')->toDateString();

        $schoolYear = $this->resolveSchoolYear(
            isset($filters['school_year_id']) ? (int) $filters['school_year_id'] : null,
            $dateLima
        );
        $computed = $this->computeDailyRows($dateLima, $schoolYear, $filters);
        $rows = $computed['rows'];
        $summary = $this->summarizeDailyRows($rows);

        // Hourly chart (06:00 to 18:00)
        $hourlyBuckets = [];
        for ($h = 6; $h <= 18; $h++) {
            $label = str_pad((string) $h, 2, '0', STR_PAD_LEFT).':00';
            $hourlyBuckets[$label] = ['hour' => $label, 'entries' => 0, 'exits' => 0];
        }

        foreach ($rows as $row) {
            if ($row['entry_time']) {
                $hourKey = substr($row['entry_time'], 0, 2).':00';
                if (isset($hourlyBuckets[$hourKey])) {
                    $hourlyBuckets[$hourKey]['entries']++;
                }
            }
            if ($row['exit_time']) {
                $hourKey = substr($row['exit_time'], 0, 2).':00';
                if (isset($hourlyBuckets[$hourKey])) {
                    $hourlyBuckets[$hourKey]['exits']++;
                }
            }
        }

        // Breakdown by educational level
        $byLevel = $rows
            ->groupBy('level_name')
            ->map(function (Collection $group, string $levelName): array {
                $total = $group->count();
                $attended = $group->where('has_entry', true)->count();
                $tardy = $group->where('is_tardy', true)->count();
                $absent = $group->where('attendance_status', DailyAttendanceStatus::ABSENT->value)->count();

                return [
                    'level' => $levelName,
                    'total' => $total,
                    'attended' => $attended,
                    'tardy' => $tardy,
                    'absent' => $absent,
                    'rate' => $total > 0 ? round(($attended / $total) * 100, 1) : 0.0,
                ];
            })
            ->values();

        // Breakdown by classroom (grade & section)
        $byClassroom = $rows
            ->groupBy('classroom_name')
            ->map(function (Collection $group, string $classroomName): array {
                $first = $group->first();
                $total = $group->count();
                $attended = $group->where('has_entry', true)->count();
                $tardy = $group->where('is_tardy', true)->count();
                $absent = $group->where('attendance_status', DailyAttendanceStatus::ABSENT->value)->count();

                return [
                    'classroom' => $classroomName,
                    'level' => $first['level_name'] ?? '—',
                    'total' => $total,
                    'attended' => $attended,
                    'tardy' => $tardy,
                    'absent' => $absent,
                    'rate' => $total > 0 ? round(($attended / $total) * 100, 1) : 0.0,
                ];
            })
            ->values();

        // Latest movements on selected date for enrolled students
        $studentIds = $rows->pluck('student_id')->all();
        $refLima = Carbon::parse($dateLima, 'America/Lima');
        $recentMovements = empty($studentIds)
            ? collect()
            : AttendanceEvent::with(['student', 'gate', 'operator', 'adjustment'])
                ->whereIn('student_id', $studentIds)
                ->where('occurred_at', '>=', $refLima->copy()->startOfDay()->subHours(6)->setTimezone('UTC'))
                ->where('occurred_at', '<=', $refLima->copy()->endOfDay()->addHours(6)->setTimezone('UTC'))
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->get()
                ->filter(fn (AttendanceEvent $ev) => $ev->occurred_at->copy()->setTimezone('America/Lima')->toDateString() === $dateLima)
                ->take(12)
                ->values()
                ->map(fn (AttendanceEvent $ev) => [
                    'id' => $ev->id,
                    'student_id' => $ev->student_id,
                    'student_code' => $ev->student?->code,
                    'student_name' => $ev->student?->full_name,
                    'photo_url' => $ev->student?->photo_url,
                    'event_type' => $ev->event_type->value,
                    'event_label' => $ev->event_type->label(),
                    'time_lima' => $ev->occurred_at->copy()->setTimezone('America/Lima')->format('H:i:s'),
                    'gate_name' => $ev->gate?->name ?? '—',
                    'operator_name' => $ev->operator?->name ?? 'Sistema',
                    'is_voided' => $ev->is_voided,
                    'source' => $ev->source,
                ]);

        return [
            'date' => $dateLima,
            'is_school_day' => $computed['is_school_day'],
            'non_school_reason' => $computed['non_school_reason'],
            'stats' => $summary,
            'hourlyChart' => array_values($hourlyBuckets),
            'byLevel' => $byLevel,
            'byClassroom' => $byClassroom,
            'recentMovements' => $recentMovements,
            'catalogs' => $this->getFilterCatalogs($schoolYear),
        ];
    }

    /**
     * Detailed single-day fiche + full timeline for a student.
     *
     * @return array<string, mixed>
     */
    public function getStudentDayDetail(Student $student, string $dateLima, ?int $schoolYearId = null): array
    {
        $schoolYear = $this->resolveSchoolYear($schoolYearId, $dateLima);
        $enrollments = $this->getEffectiveEnrollments($schoolYear, ['student_id' => $student->id], $dateLima);
        $fallbackYearEnrollment = $schoolYear
            ? StudentEnrollment::where('student_id', $student->id)
                ->where('school_year_id', $schoolYear->id)
                ->orderByDesc('enrolled_at')
                ->first()
            : $student->currentEnrollment;
        $enrollment = $enrollments->first() ?? $fallbackYearEnrollment;
        $enrollment?->loadMissing(['classroom.educationalLevel', 'classroom.shift', 'schoolYear']);

        $computed = $this->computeDailyRows($dateLima, $schoolYear, ['student_id' => $student->id]);
        $daySummary = $computed['rows']->first();

        $refLima = Carbon::parse($dateLima, 'America/Lima');
        $allDayEvents = AttendanceEvent::with(['gate', 'operator', 'adjustments.creator'])
            ->where('student_id', $student->id)
            ->where('occurred_at', '>=', $refLima->copy()->startOfDay()->subHours(6)->setTimezone('UTC'))
            ->where('occurred_at', '<=', $refLima->copy()->endOfDay()->addHours(6)->setTimezone('UTC'))
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get()
            ->filter(fn (AttendanceEvent $ev) => $ev->occurred_at->copy()->setTimezone('America/Lima')->toDateString() === $dateLima)
            ->values();

        $validEvents = $allDayEvents->filter(fn (AttendanceEvent $ev) => ! $ev->is_voided)->values();
        $firstEntry = $validEvents->first(fn (AttendanceEvent $ev) => $ev->event_type === AttendanceEventType::ENTRY);
        $lastExit = $validEvents->reverse()->first(fn (AttendanceEvent $ev) => $ev->event_type === AttendanceEventType::EXIT);

        $elapsedMinutes = null;
        if ($firstEntry && $lastExit && $lastExit->occurred_at->greaterThan($firstEntry->occurred_at)) {
            $elapsedMinutes = (int) $firstEntry->occurred_at->diffInMinutes($lastExit->occurred_at);
        } elseif ($firstEntry && ! $lastExit && ! $firstEntry->is_unclosed && $dateLima === Carbon::now('America/Lima')->toDateString()) {
            $elapsedMinutes = max(0, (int) $firstEntry->occurred_at->diffInMinutes(Carbon::now('UTC')));
        }

        $timeline = $allDayEvents->map(fn (AttendanceEvent $ev) => [
            'id' => $ev->id,
            'event_type' => $ev->event_type->value,
            'event_label' => $ev->event_type->label(),
            'schedule_status' => $ev->schedule_status?->value ?? 'ON_TIME',
            'schedule_status_label' => $ev->schedule_status?->label() ?? 'Puntual',
            'minutes_late' => $ev->minutes_late ?? 0,
            'time_lima' => $ev->occurred_at->copy()->setTimezone('America/Lima')->format('H:i:s'),
            'occurred_at_lima' => $ev->occurred_at_lima,
            'source' => $ev->source,
            'is_admin_correction' => $ev->source === 'ADMIN_CORRECTION',
            'is_unclosed' => $ev->is_unclosed,
            'is_voided' => $ev->is_voided,
            'notes' => $ev->notes,
            'gate_name' => $ev->gate?->name ?? '—',
            'operator_name' => $ev->operator?->name ?? 'Sistema',
            'adjustments' => $ev->adjustments->map(fn ($adj) => [
                'id' => $adj->id,
                'type' => $adj->adjustment_type->value,
                'reason' => $adj->reason,
                'creator_name' => $adj->creator?->name ?? 'Administrador',
                'created_at_lima' => $adj->created_at?->setTimezone('America/Lima')->format('d/m/Y H:i:s'),
            ])->values(),
        ]);

        $incidents = AttendanceIncident::with(['reporter:id,name', 'resolver:id,name'])
            ->where('student_id', $student->id)
            ->whereDate('incident_date', $dateLima)
            ->orderByDesc('id')
            ->get()
            ->map(fn (AttendanceIncident $inc) => [
                'id' => $inc->id,
                'type' => $inc->incident_type->value,
                'type_label' => $inc->incident_type->label(),
                'status' => $inc->status->value,
                'status_label' => $inc->status->label(),
                'description' => $inc->description,
                'resolution_notes' => $inc->resolution_notes,
                'reporter_name' => $inc->reporter?->name ?? 'Sistema',
                'resolver_name' => $inc->resolver?->name,
                'resolved_at_lima' => $inc->resolved_at?->setTimezone('America/Lima')->format('d/m/Y H:i'),
            ]);

        $justifications = AttendanceJustification::with(['registrar:id,name', 'reviewer:id,name'])
            ->where('student_id', $student->id)
            ->whereDate('start_date', '<=', $dateLima)
            ->whereDate('end_date', '>=', $dateLima)
            ->orderByDesc('id')
            ->get()
            ->map(fn (AttendanceJustification $j) => [
                'id' => $j->id,
                'type' => $j->justification_type->value,
                'type_label' => $j->justification_type->label(),
                'status' => $j->status->value,
                'status_label' => $j->status->label(),
                'start_date' => $j->start_date->toDateString(),
                'end_date' => $j->end_date->toDateString(),
                'reason' => $j->reason,
                'description' => $j->description,
                'has_document' => $j->document_path !== null,
                'document_name' => $j->document_name,
                'registrar_name' => $j->registrar?->name ?? '—',
                'reviewer_name' => $j->reviewer?->name,
                'review_notes' => $j->review_notes,
            ]);

        return [
            'date' => $dateLima,
            'is_school_day' => $computed['is_school_day'],
            'non_school_reason' => $computed['non_school_reason'],
            'student' => [
                'id' => $student->id,
                'code' => $student->code,
                'full_name' => $student->full_name,
                'photo_url' => $student->photo_url,
                'document_number' => $student->document_number,
                'level_name' => $enrollment?->classroom?->educationalLevel?->name ?? '—',
                'grade' => $enrollment?->classroom?->grade ?? '—',
                'section' => $enrollment?->classroom?->section ?? '—',
                'classroom_name' => $enrollment?->classroom?->full_name ?? '—',
                'shift_name' => $enrollment?->classroom?->shift?->name ?? '—',
                'school_year_name' => $enrollment?->schoolYear?->name ?? $schoolYear?->name ?? '—',
                'school_year_id' => $enrollment?->school_year_id ?? $schoolYear?->id,
            ],
            'daySummary' => [
                'first_entry' => $daySummary['entry_time'] ?? null,
                'last_exit' => $daySummary['exit_time'] ?? null,
                'attendance_status' => $daySummary['attendance_status'] ?? DailyAttendanceStatus::ABSENT->value,
                'attendance_status_label' => $daySummary['attendance_status_label'] ?? 'Sin matrícula en fecha',
                'presence_state' => $daySummary['presence_state'] ?? 'OUTSIDE',
                'elapsed_minutes' => $elapsedMinutes,
                'observations' => $daySummary['observations'] ?? '',
            ],
            'timeline' => $timeline,
            'incidents' => $incidents,
            'justifications' => $justifications,
        ];
    }

    /**
     * Individual student attendance history & visual calendar across daily/weekly/monthly/period/school_year.
     * Excludes holidays and non-school days from absence counts and percentage denominator!
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getStudentHistory(Student $student, array $filters = []): array
    {
        $schoolYear = $this->resolveSchoolYear(isset($filters['school_year_id']) ? (int) $filters['school_year_id'] : null);
        $periodType = (string) ($filters['period_type'] ?? 'monthly');
        $todayLima = Carbon::now('America/Lima');

        [$startDate, $endDate] = $this->resolveHistoryRange($periodType, $filters, $schoolYear, $todayLima);

        // Preload holidays/suspensions in range for this school year
        $nonSchoolEvents = $schoolYear
            ? SchoolCalendarEvent::query()
                ->active()
                ->where('affects_attendance', true)
                ->whereDate('start_date', '<=', $endDate->toDateString())
                ->whereDate('end_date', '>=', $startDate->toDateString())
                ->whereHas('calendar', fn ($q) => $q->where('school_year_id', $schoolYear->id)->where('status', 'ACTIVE'))
                ->get()
            : collect();

        // Preload valid attendance events for this student in range
        $eventsByDate = AttendanceEvent::where('student_id', $student->id)
            ->valid()
            ->where('occurred_at', '>=', $startDate->copy()->startOfDay()->subHours(6)->setTimezone('UTC'))
            ->where('occurred_at', '<=', $endDate->copy()->endOfDay()->addHours(6)->setTimezone('UTC'))
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (AttendanceEvent $ev) => $ev->occurred_at->copy()->setTimezone('America/Lima')->toDateString());

        // Preload justifications (APPROVED and PENDING) in range
        $justificationsInRange = AttendanceJustification::where('student_id', $student->id)
            ->whereIn('status', [
                AttendanceJustificationStatus::APPROVED->value,
                AttendanceJustificationStatus::PENDING->value,
            ])
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->get();

        // Preload open / under-review incidents in range
        $openIncidentDates = AttendanceIncident::where('student_id', $student->id)
            ->whereIn('status', [
                AttendanceIncidentStatus::OPEN->value,
                AttendanceIncidentStatus::UNDER_REVIEW->value,
            ])
            ->whereDate('incident_date', '>=', $startDate->toDateString())
            ->whereDate('incident_date', '<=', $endDate->toDateString())
            ->get()
            ->mapWithKeys(fn (AttendanceIncident $inc) => [$inc->incident_date->toDateString() => true]);

        // Preload student's enrollments STRICTLY in this school year to respect enrolled_at / withdrawn_at bounds
        $enrollments = $schoolYear
            ? StudentEnrollment::with(['classroom.educationalLevel', 'classroom.shift', 'schoolYear'])
                ->where('student_id', $student->id)
                ->where('school_year_id', $schoolYear->id)
                ->orderByDesc('enrolled_at')
                ->orderByDesc('id')
                ->get()
            : collect();

        // Do NOT fall back to another school year's enrollment when inspecting a specific school year
        $primaryEnrollment = $enrollments->firstWhere('status', EnrollmentStatus::Active)
            ?? $enrollments->first();
        $primaryEnrollment?->loadMissing(['classroom.educationalLevel', 'classroom.shift', 'schoolYear']);

        $institution = Institution::current();
        $days = [];
        $schoolDaysElapsed = 0;
        $presentDays = 0;
        $tardyDays = 0;
        $absentDays = 0;
        $justifiedDays = 0;
        $pendingDays = 0;
        $yearEndStr = $schoolYear?->ends_at?->toDateString();

        foreach (CarbonPeriod::create($startDate, $endDate) as $day) {
            $dStr = $day->toDateString();
            $isWeekend = $day->isWeekend();
            $outOfYear = ! $schoolYear
                || $dStr < $schoolYear->starts_at->toDateString()
                || $dStr > $schoolYear->ends_at->toDateString();

            $matchingHoliday = $nonSchoolEvents->first(
                fn (SchoolCalendarEvent $ev) => $dStr >= $ev->start_date->toDateString() && $dStr <= $ev->end_date->toDateString()
            );

            $isNonSchoolDay = $isWeekend || $outOfYear || $matchingHoliday !== null;

            // Check if student was effectively enrolled on $dStr within this school year
            $effectiveEnrollment = $enrollments->first(function (StudentEnrollment $en) use ($dStr, $yearEndStr): bool {
                if ($en->status === EnrollmentStatus::Withdrawn && ! $en->withdrawn_at) {
                    return false;
                }

                $afterStart = ! $en->enrolled_at || $en->enrolled_at->toDateString() <= $dStr;
                if (! $en->withdrawn_at) {
                    return $afterStart;
                }

                $withdrawnStr = $en->withdrawn_at->toDateString();
                // If withdrawn_at is the official closing day of the school year (annual closure), include that day;
                // otherwise mid-year withdrawal/transfer takes effect on withdrawn_at.
                $beforeEnd = ($yearEndStr !== null && $withdrawnStr >= $yearEndStr)
                    ? $dStr <= $withdrawnStr
                    : $dStr < $withdrawnStr;

                return $afterStart && $beforeEnd;
            });

            $dayEvents = $eventsByDate->get($dStr, collect());
            $firstEntry = $dayEvents->first(fn (AttendanceEvent $e) => $e->event_type === AttendanceEventType::ENTRY);
            $lastExit = $dayEvents->reverse()->first(fn (AttendanceEvent $e) => $e->event_type === AttendanceEventType::EXIT);

            $isApprovedJustified = $justificationsInRange->contains(
                fn (AttendanceJustification $j) => $j->status === AttendanceJustificationStatus::APPROVED
                    && $dStr >= $j->start_date->toDateString()
                    && $dStr <= $j->end_date->toDateString()
            );

            $hasPendingJustification = $justificationsInRange->contains(
                fn (AttendanceJustification $j) => $j->status === AttendanceJustificationStatus::PENDING
                    && $dStr >= $j->start_date->toDateString()
                    && $dStr <= $j->end_date->toDateString()
            );

            $hasOpenIncident = $openIncidentDates->has($dStr);

            if ($isNonSchoolDay) {
                $calendarStatus = 'NON_SCHOOL_DAY';
                $label = $matchingHoliday?->title ?? ($isWeekend ? 'Fin de semana' : 'Fuera de periodo');
            } elseif (! $effectiveEnrollment || $dStr > $todayLima->toDateString()) {
                $calendarStatus = 'NO_DATA';
                $label = $dStr > $todayLima->toDateString() ? 'Próximo' : 'Sin matrícula vigente';
            } elseif ($firstEntry) {
                $schoolDaysElapsed++;
                $unclosedSuffix = $firstEntry->is_unclosed ? ' · Sin salida' : '';
                if ($firstEntry->schedule_status === AttendanceScheduleStatus::TARDY) {
                    $calendarStatus = 'TARDY';
                    $label = "Tardanza (+{$firstEntry->minutes_late}m){$unclosedSuffix}";
                    $tardyDays++;
                    $presentDays++;
                } else {
                    $calendarStatus = 'PRESENT';
                    $label = "Presente{$unclosedSuffix}";
                    $presentDays++;
                }
            } elseif ($isApprovedJustified) {
                $schoolDaysElapsed++;
                $calendarStatus = 'JUSTIFIED';
                $label = 'Justificado';
                $justifiedDays++;
            } elseif ($lastExit) {
                // Orphan exit without entry requires administrative review instead of silent absence
                $pendingDays++;
                $calendarStatus = 'PENDING_REVIEW';
                $label = 'Salida sin ingreso';
            } else {
                $shift = $effectiveEnrollment->classroom?->shift;
                if ($dStr === $todayLima->toDateString() && ! $this->hasToleranceExpired($todayLima, $shift, $institution)) {
                    $calendarStatus = 'PENDING_REVIEW';
                    $label = 'En horario de ingreso';
                    $pendingDays++;
                } elseif ($hasPendingJustification || $hasOpenIncident) {
                    $calendarStatus = 'PENDING_REVIEW';
                    $label = $hasPendingJustification ? 'Justificación en revisión' : 'Incidencia en revisión';
                    $pendingDays++;
                } else {
                    $schoolDaysElapsed++;
                    $calendarStatus = 'ABSENT';
                    $label = 'Ausente';
                    $absentDays++;
                }
            }

            $days[] = [
                'date' => $dStr,
                'day_number' => $day->day,
                'day_of_week' => $day->dayOfWeekIso,
                'status' => $calendarStatus,
                'label' => $label,
                'entry_time' => $firstEntry?->occurred_at->copy()->setTimezone('America/Lima')->format('H:i'),
                'exit_time' => $lastExit?->occurred_at->copy()->setTimezone('America/Lima')->format('H:i'),
                'classroom_name' => $effectiveEnrollment?->classroom?->full_name,
            ];
        }

        // Return null when 0 evaluated school days exist so UI never displays a misleading 100% on future/unenrolled years
        $attendancePercentage = $schoolDaysElapsed > 0
            ? round(($presentDays / $schoolDaysElapsed) * 100, 1)
            : null;

        $effectivePercentage = $schoolDaysElapsed > 0
            ? round((($presentDays + $justifiedDays) / $schoolDaysElapsed) * 100, 1)
            : null;

        return [
            'student' => [
                'id' => $student->id,
                'code' => $student->code,
                'full_name' => $student->full_name,
                'photo_url' => $student->photo_url,
                'has_enrollment_in_year' => $primaryEnrollment !== null,
                'level_name' => $primaryEnrollment?->classroom?->educationalLevel?->name ?? 'SIN MATRÍCULA',
                'classroom_name' => $primaryEnrollment?->classroom?->full_name ?? 'SIN AULA EN ESTE AÑO',
                'shift_name' => $primaryEnrollment?->classroom?->shift?->name ?? '—',
                'school_year_name' => $schoolYear?->name ?? '—',
                'school_year_starts_at' => $schoolYear?->starts_at?->toDateString(),
                'school_year_ends_at' => $schoolYear?->ends_at?->toDateString(),
            ],
            'period' => [
                'type' => $periodType,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'month' => $startDate->format('Y-m'),
            ],
            'summary' => [
                'school_days' => $schoolDaysElapsed,
                'present_days' => $presentDays,
                'punctual_days' => max(0, $presentDays - $tardyDays),
                'tardy_days' => $tardyDays,
                'absent_days' => $absentDays,
                'justified_days' => $justifiedDays,
                'pending_days' => $pendingDays,
                'attendance_percentage' => $attendancePercentage,
                'effective_percentage' => $effectivePercentage,
            ],
            'days' => $days,
            'catalogs' => [
                'schoolYears' => SchoolYear::orderByDesc('starts_at')->get([
                    'id',
                    'name',
                    'starts_at',
                    'ends_at',
                    'status',
                    'is_active',
                    'is_current',
                ]),
                'selectedYear' => $schoolYear,
            ],
        ];
    }

    /**
     * @param  array<int>  $studentIds
     * @return Collection<int, Collection<int, AttendanceEvent>>
     */
    protected function fetchValidEventsForDate(array $studentIds, string $dateLima): Collection
    {
        $ref = Carbon::parse($dateLima, 'America/Lima');

        return AttendanceEvent::query()
            ->valid()
            ->whereIn('student_id', $studentIds)
            ->where('occurred_at', '>=', $ref->copy()->startOfDay()->subHours(6)->setTimezone('UTC'))
            ->where('occurred_at', '<=', $ref->copy()->endOfDay()->addHours(6)->setTimezone('UTC'))
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get()
            ->filter(fn (AttendanceEvent $ev) => $ev->occurred_at->copy()->setTimezone('America/Lima')->toDateString() === $dateLima)
            ->groupBy('student_id');
    }

    protected function determineDailyStatus(
        string $dateLima,
        string $todayLima,
        Carbon $nowLima,
        bool $isSchoolDay,
        ?AttendanceEvent $firstEntry,
        ?AttendanceEvent $lastExit,
        ?AttendanceEvent $lastValid,
        ?SchoolShift $shift,
        ?Institution $institution,
        bool $hasApprovedJustification,
        bool $hasPendingReviewItem
    ): DailyAttendanceStatus {
        if ($firstEntry) {
            if ($firstEntry->schedule_status === AttendanceScheduleStatus::TARDY) {
                return DailyAttendanceStatus::TARDY;
            }

            if ($lastValid && $lastValid->event_type === AttendanceEventType::EXIT) {
                return DailyAttendanceStatus::LEFT;
            }

            if ($dateLima === $todayLima && ! $firstEntry->is_unclosed) {
                return DailyAttendanceStatus::INSIDE;
            }

            return DailyAttendanceStatus::PRESENT;
        }

        if (! $isSchoolDay) {
            return DailyAttendanceStatus::NON_SCHOOL_DAY;
        }

        if ($hasApprovedJustification) {
            return DailyAttendanceStatus::JUSTIFIED;
        }

        if ($dateLima > $todayLima) {
            return DailyAttendanceStatus::PENDING_REVIEW;
        }

        if ($dateLima === $todayLima && ! $this->hasToleranceExpired($nowLima, $shift, $institution)) {
            return DailyAttendanceStatus::PENDING_REVIEW;
        }

        if ($hasPendingReviewItem) {
            return DailyAttendanceStatus::PENDING_REVIEW;
        }

        return DailyAttendanceStatus::ABSENT;
    }

    protected function hasToleranceExpired(Carbon $nowLima, ?SchoolShift $shift, ?Institution $institution): bool
    {
        $startStr = $shift?->start_time ?? '08:00:00';
        if (strlen($startStr) === 5) {
            $startStr .= ':00';
        }

        $tolerance = $shift?->custom_tolerance_minutes
            ?? $institution?->entry_tolerance_minutes
            ?? 10;

        $limit = Carbon::parse($nowLima->toDateString().' '.$startStr, 'America/Lima')->addMinutes($tolerance);

        return $nowLima->greaterThan($limit);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<string, int>
     */
    public function summarizeDailyRows(Collection $rows): array
    {
        return [
            'total_enrolled' => $rows->count(),
            'with_entry' => $rows->where('has_entry', true)->count(),
            'with_exit' => $rows->where('has_exit', true)->count(),
            'currently_inside' => $rows->where('presence_state', 'INSIDE')->count(),
            'without_entry' => $rows->where('has_entry', false)->count(),
            'tardy_count' => $rows->where('is_tardy', true)->count(),
            'absent_count' => $rows->where('attendance_status', DailyAttendanceStatus::ABSENT->value)->count(),
            'justified_count' => $rows->where('attendance_status', DailyAttendanceStatus::JUSTIFIED->value)->count(),
            'with_incidents' => $rows->filter(fn ($r) => $r['incidents_count'] > 0)->count(),
            'pending_review' => $rows->where('attendance_status', DailyAttendanceStatus::PENDING_REVIEW->value)->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function resolveHistoryRange(string $periodType, array $filters, ?SchoolYear $schoolYear, Carbon $todayLima): array
    {
        // Default reference date clamped to the selected school year so switching school_year_id never lands out of bounds
        $defaultRefDate = $todayLima->copy();
        if ($schoolYear) {
            $yearStart = Carbon::parse($schoolYear->starts_at->toDateString(), 'America/Lima');
            $yearEnd = Carbon::parse($schoolYear->ends_at->toDateString(), 'America/Lima');
            if ($defaultRefDate->lt($yearStart)) {
                $defaultRefDate = $yearStart->copy();
            } elseif ($defaultRefDate->gt($yearEnd)) {
                $defaultRefDate = $yearEnd->copy();
            }
        }

        return match ($periodType) {
            'daily' => [
                $d = ! empty($filters['date'])
                    ? Carbon::parse((string) $filters['date'], 'America/Lima')
                    : $defaultRefDate->copy(),
                $d->copy(),
            ],
            'weekly' => [
                ($ref = ! empty($filters['date'])
                    ? Carbon::parse((string) $filters['date'], 'America/Lima')
                    : $defaultRefDate->copy())->copy()->startOfWeek(),
                $ref->copy()->endOfWeek(),
            ],
            'custom' => (function () use ($filters, $defaultRefDate): array {
                $from = ! empty($filters['date_from'])
                    ? Carbon::parse((string) $filters['date_from'], 'America/Lima')
                    : $defaultRefDate->copy()->startOfMonth();
                $to = ! empty($filters['date_to'])
                    ? Carbon::parse((string) $filters['date_to'], 'America/Lima')
                    : $defaultRefDate->copy();

                return $from->lte($to) ? [$from, $to] : [$to, $from];
            })(),
            'school_year' => [
                $schoolYear
                    ? Carbon::parse($schoolYear->starts_at->toDateString(), 'America/Lima')->startOfYear()
                    : $todayLima->copy()->startOfYear(),
                $schoolYear
                    ? Carbon::parse($schoolYear->ends_at->toDateString(), 'America/Lima')->endOfYear()
                    : $todayLima->copy()->endOfYear(),
            ],
            default => [
                ($m = ! empty($filters['month'])
                    ? Carbon::parse($filters['month'].'-01', 'America/Lima')
                    : $defaultRefDate->copy()->startOfMonth())->copy()->startOfMonth(),
                $m->copy()->endOfMonth(),
            ],
        };
    }
}
