<?php

namespace App\Modules\AttendanceRegister\Services;

use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Enums\AttendanceScheduleStatus;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\AttendanceRegister\Enums\AttendanceIncidentStatus;
use App\Modules\AttendanceRegister\Enums\AttendanceJustificationStatus;
use App\Modules\AttendanceRegister\Models\AttendanceIncident;
use App\Modules\AttendanceRegister\Models\AttendanceJustification;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolCalendarEvent;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class AttendanceReportService
{
    public function __construct(
        protected AttendanceQueryService $queryService
    ) {}

    /**
     * Generate report payload for any of the 5 report types:
     * daily | monthly | section | level | individual
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function generateReport(string $reportType, array $filters = []): array
    {
        $referenceDate = ! empty($filters['date'])
            ? (string) $filters['date']
            : (! empty($filters['month']) ? ((string) $filters['month']).'-01' : null);

        $schoolYear = $this->queryService->resolveSchoolYear(
            isset($filters['school_year_id']) ? (int) $filters['school_year_id'] : null,
            $referenceDate
        );

        return match ($reportType) {
            'monthly' => $this->buildMonthlyReport($schoolYear, $filters),
            'section' => $this->buildSectionReport($schoolYear, $filters),
            'level' => $this->buildLevelReport($schoolYear, $filters),
            'individual' => $this->buildIndividualReport($schoolYear, $filters),
            default => $this->buildDailyReport($schoolYear, $filters),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function buildDailyReport(?SchoolYear $schoolYear, array $filters): array
    {
        $dateLima = ! empty($filters['date'])
            ? Carbon::parse((string) $filters['date'], 'America/Lima')->toDateString()
            : Carbon::now('America/Lima')->toDateString();

        $computed = $this->queryService->computeDailyRows($dateLima, $schoolYear, $filters);

        return [
            'type' => 'daily',
            'title' => "Reporte Diario de Asistencia ({$dateLima})",
            'date' => $dateLima,
            'school_year' => $schoolYear?->name,
            'is_school_day' => $computed['is_school_day'],
            'summary' => $this->queryService->summarizeDailyRows($computed['rows']),
            'headings' => ['Código', 'Alumno', 'Nivel', 'Grado', 'Sección', 'Ingreso', 'Salida', 'Estado', 'Observaciones'],
            'rows' => $computed['rows']->map(fn (array $r) => [
                'code' => $r['student_code'],
                'student' => $r['full_name'],
                'level' => $r['level_name'],
                'grade' => $r['grade'],
                'section' => $r['section'],
                'entry_time' => $r['entry_time'] ?? '—',
                'exit_time' => $r['exit_time'] ?? '—',
                'status' => $r['attendance_status_label'],
                'observations' => $r['observations'] ?: '—',
            ])->values(),
        ];
    }

    /**
     * Monthly attendance per student excluding non-school days and holidays from denominator.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function buildMonthlyReport(?SchoolYear $schoolYear, array $filters): array
    {
        $monthStr = ! empty($filters['month']) ? (string) $filters['month'] : Carbon::now('America/Lima')->format('Y-m');
        $start = Carbon::parse("{$monthStr}-01", 'America/Lima')->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $nowLima = Carbon::now('America/Lima');
        $todayStr = $nowLima->toDateString();

        // Load all enrollments in this school year matching classroom/level/shift filters (including mid-year transfers & closed years)
        $allYearEnrollments = $this->loadYearEnrollmentsForReport($schoolYear, $filters);
        $schoolDays = $this->getElapsedSchoolDates($start, $end, $schoolYear, $todayStr);

        if ($allYearEnrollments->isEmpty()) {
            return [
                'type' => 'monthly',
                'title' => "Reporte Mensual de Asistencia ({$monthStr})",
                'month' => $monthStr,
                'school_days_count' => count($schoolDays),
                'headings' => ['Código', 'Alumno', 'Aula', 'Días Lectivos', 'Asistencias', 'Tardanzas', 'Justificadas', 'Injustificadas', '% Asistencia'],
                'rows' => collect(),
            ];
        }

        $enrollmentsByStudent = $allYearEnrollments->groupBy('student_id');
        $studentIds = $enrollmentsByStudent->keys()->all();

        $eventsByStudentDate = AttendanceEvent::valid()
            ->whereIn('student_id', $studentIds)
            ->where('event_type', AttendanceEventType::ENTRY)
            ->where('occurred_at', '>=', $start->copy()->startOfDay()->subHours(6)->setTimezone('UTC'))
            ->where('occurred_at', '<=', $end->copy()->endOfDay()->addHours(6)->setTimezone('UTC'))
            ->orderBy('occurred_at')
            ->get()
            ->groupBy([
                'student_id',
                fn (AttendanceEvent $ev) => $ev->occurred_at->copy()->setTimezone('America/Lima')->toDateString(),
            ]);

        $justificationsByStudent = AttendanceJustification::whereIn('student_id', $studentIds)
            ->whereIn('status', [
                AttendanceJustificationStatus::APPROVED->value,
                AttendanceJustificationStatus::PENDING->value,
            ])
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get()
            ->groupBy('student_id');

        $openIncidentsByStudentDate = AttendanceIncident::whereIn('student_id', $studentIds)
            ->whereIn('status', [
                AttendanceIncidentStatus::OPEN->value,
                AttendanceIncidentStatus::UNDER_REVIEW->value,
            ])
            ->whereDate('incident_date', '>=', $start->toDateString())
            ->whereDate('incident_date', '<=', $end->toDateString())
            ->get()
            ->groupBy([
                'student_id',
                fn (AttendanceIncident $inc) => $inc->incident_date->toDateString(),
            ]);

        $institution = Institution::current();
        $yearEndStr = $schoolYear?->ends_at?->toDateString();

        $rows = $enrollmentsByStudent->map(function (Collection $studentEnrollments) use (
            $schoolDays,
            $eventsByStudentDate,
            $justificationsByStudent,
            $openIncidentsByStudentDate,
            $todayStr,
            $nowLima,
            $institution,
            $yearEndStr
        ): array {
            /** @var StudentEnrollment $primaryEn */
            $primaryEn = $studentEnrollments->firstWhere('status', EnrollmentStatus::Active) ?? $studentEnrollments->first();
            $student = $primaryEn->student;
            $studentDates = $eventsByStudentDate->get($student->id, collect());
            $studentJustifications = $justificationsByStudent->get($student->id, collect());
            $studentIncidents = $openIncidentsByStudentDate->get($student->id, collect());

            $effectiveDays = 0;
            $attended = 0;
            $tardy = 0;
            $justified = 0;
            $unjustified = 0;

            foreach ($schoolDays as $dStr) {
                /** @var StudentEnrollment|null $dayEn */
                $dayEn = $studentEnrollments->first(function (StudentEnrollment $en) use ($dStr, $yearEndStr): bool {
                    if ($en->status === EnrollmentStatus::Withdrawn && ! $en->withdrawn_at) {
                        return false;
                    }
                    $afterStart = ! $en->enrolled_at || $en->enrolled_at->toDateString() <= $dStr;
                    if (! $en->withdrawn_at) {
                        return $afterStart;
                    }
                    $wStr = $en->withdrawn_at->toDateString();
                    $beforeEnd = ($yearEndStr !== null && $wStr >= $yearEndStr) ? $dStr <= $wStr : $dStr < $wStr;

                    return $afterStart && $beforeEnd;
                });

                if (! $dayEn) {
                    continue;
                }

                /** @var Collection<int, AttendanceEvent> $entries */
                $entries = $studentDates->get($dStr, collect());
                $firstEntry = $entries->first();

                if ($firstEntry) {
                    $effectiveDays++;
                    $attended++;
                    if ($firstEntry->schedule_status === AttendanceScheduleStatus::TARDY) {
                        $tardy++;
                    }
                } elseif ($studentJustifications->contains(
                    fn (AttendanceJustification $j) => $j->status === AttendanceJustificationStatus::APPROVED
                        && $dStr >= $j->start_date->toDateString()
                        && $dStr <= $j->end_date->toDateString()
                )) {
                    $effectiveDays++;
                    $justified++;
                } else {
                    $hasPendingJustification = $studentJustifications->contains(
                        fn (AttendanceJustification $j) => $j->status === AttendanceJustificationStatus::PENDING
                            && $dStr >= $j->start_date->toDateString()
                            && $dStr <= $j->end_date->toDateString()
                    );
                    $hasOpenIncident = $studentIncidents->has($dStr);
                    $withinTodayTolerance = $dStr === $todayStr
                        && ! $this->hasShiftToleranceExpired($nowLima, $dayEn->classroom?->shift, $institution);

                    if ($hasPendingJustification || $hasOpenIncident || $withinTodayTolerance) {
                        // Exclude pending-review days from unjustified absences until resolved
                        continue;
                    }

                    $effectiveDays++;
                    $unjustified++;
                }
            }

            $pct = $effectiveDays > 0 ? round(($attended / $effectiveDays) * 100, 1).'%' : '—';

            return [
                'code' => $student->code,
                'student' => $student->full_name,
                'classroom' => $primaryEn->classroom?->full_name ?? '—',
                'school_days' => $effectiveDays,
                'attended' => $attended,
                'tardy' => $tardy,
                'justified' => $justified,
                'unjustified' => $unjustified,
                'percentage' => $pct,
            ];
        })->sortBy('student', SORT_NATURAL | SORT_FLAG_CASE)->values();

        return [
            'type' => 'monthly',
            'title' => "Reporte Mensual de Asistencia ({$monthStr})",
            'month' => $monthStr,
            'school_year' => $schoolYear?->name,
            'school_days_count' => count($schoolDays),
            'headings' => ['Código', 'Alumno', 'Aula', 'Días Lectivos', 'Asistencias', 'Tardanzas', 'Justificadas', 'Injustificadas', '% Asistencia'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function buildSectionReport(?SchoolYear $schoolYear, array $filters): array
    {
        $dateLima = ! empty($filters['date'])
            ? Carbon::parse((string) $filters['date'], 'America/Lima')->toDateString()
            : Carbon::now('America/Lima')->toDateString();

        $computed = $this->queryService->computeDailyRows($dateLima, $schoolYear, $filters);

        $rows = $computed['rows']
            ->groupBy('classroom_name')
            ->map(function (Collection $group, string $classroomName): array {
                $first = $group->first();
                $total = $group->count();
                $present = $group->where('has_entry', true)->count();
                $absent = $group->where('attendance_status', 'ABSENT')->count();
                $tardy = $group->where('is_tardy', true)->count();
                $pct = $total > 0 ? round(($present / $total) * 100, 1) : 0.0;

                return [
                    'level' => $first['level_name'] ?? '—',
                    'classroom' => $classroomName,
                    'total' => $total,
                    'present' => $present,
                    'absent' => $absent,
                    'tardy' => $tardy,
                    'percentage' => "{$pct}%",
                ];
            })
            ->values();

        return [
            'type' => 'section',
            'title' => "Reporte por Sección ({$dateLima})",
            'date' => $dateLima,
            'school_year' => $schoolYear?->name,
            'headings' => ['Nivel', 'Grado y Sección', 'Matriculados', 'Presentes', 'Ausentes', 'Tardanzas', '% Asistencia'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function buildLevelReport(?SchoolYear $schoolYear, array $filters): array
    {
        $dateLima = ! empty($filters['date'])
            ? Carbon::parse((string) $filters['date'], 'America/Lima')->toDateString()
            : Carbon::now('America/Lima')->toDateString();

        $computed = $this->queryService->computeDailyRows($dateLima, $schoolYear, $filters);

        $rows = $computed['rows']
            ->groupBy('level_name')
            ->map(function (Collection $group, string $levelName): array {
                $total = $group->count();
                $present = $group->where('has_entry', true)->count();
                $absent = $group->where('attendance_status', 'ABSENT')->count();
                $tardy = $group->where('is_tardy', true)->count();
                $pct = $total > 0 ? round(($present / $total) * 100, 1) : 0.0;

                return [
                    'level' => $levelName,
                    'total' => $total,
                    'present' => $present,
                    'absent' => $absent,
                    'tardy' => $tardy,
                    'percentage' => "{$pct}%",
                ];
            })
            ->values();

        return [
            'type' => 'level',
            'title' => "Reporte por Nivel Educativo ({$dateLima})",
            'date' => $dateLima,
            'school_year' => $schoolYear?->name,
            'headings' => ['Nivel Educativo', 'Matriculados', 'Presentes', 'Ausentes', 'Tardanzas', '% Asistencia'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function buildIndividualReport(?SchoolYear $schoolYear, array $filters): array
    {
        $student = ! empty($filters['student_id'])
            ? Student::find((int) $filters['student_id'])
            : Student::orderBy('last_name')->first();

        if (! $student) {
            return [
                'type' => 'individual',
                'title' => 'Reporte Individual de Asistencia',
                'headings' => ['Fecha', 'Estado', 'Ingreso', 'Salida', 'Detalle'],
                'rows' => collect(),
            ];
        }

        $history = $this->queryService->getStudentHistory($student, [
            ...$filters,
            'period_type' => $filters['period_type'] ?? 'monthly',
            'school_year_id' => $schoolYear?->id,
        ]);

        $rows = collect($history['days'])->map(fn (array $d) => [
            'date' => $d['date'],
            'status' => $d['label'],
            'entry_time' => $d['entry_time'] ?? '—',
            'exit_time' => $d['exit_time'] ?? '—',
            'classroom' => $d['classroom_name'] ?? '—',
        ]);

        return [
            'type' => 'individual',
            'title' => "Reporte Individual: {$student->full_name} ({$student->code})",
            'student' => $history['student'],
            'summary' => $history['summary'],
            'headings' => ['Fecha', 'Estado', 'Ingreso', 'Salida', 'Aula'],
            'rows' => $rows,
        ];
    }

    /**
     * Return list of elapsed official school day strings (YYYY-MM-DD) within [start, end],
     * excluding weekends, out-of-bounds dates, future dates, and calendar holidays/vacations.
     *
     * @return list<string>
     */
    protected function getElapsedSchoolDates(Carbon $start, Carbon $end, ?SchoolYear $schoolYear, string $todayStr): array
    {
        if (! $schoolYear) {
            return [];
        }

        $holidays = SchoolCalendarEvent::query()
            ->active()
            ->where('affects_attendance', true)
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->whereHas('calendar', fn ($q) => $q->where('school_year_id', $schoolYear->id)->where('status', 'ACTIVE'))
            ->get();

        $dates = [];
        foreach (CarbonPeriod::create($start, $end) as $day) {
            $dStr = $day->toDateString();
            if ($dStr > $todayStr || $day->isWeekend()) {
                continue;
            }
            if ($dStr < $schoolYear->starts_at->toDateString() || $dStr > $schoolYear->ends_at->toDateString()) {
                continue;
            }
            $isHoliday = $holidays->contains(
                fn (SchoolCalendarEvent $ev) => $dStr >= $ev->start_date->toDateString() && $dStr <= $ev->end_date->toDateString()
            );
            if ($isHoliday) {
                continue;
            }

            $dates[] = $dStr;
        }

        return $dates;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, StudentEnrollment>
     */
    protected function loadYearEnrollmentsForReport(?SchoolYear $schoolYear, array $filters): Collection
    {
        if (! $schoolYear) {
            return collect();
        }

        $query = StudentEnrollment::with(['student', 'classroom.educationalLevel', 'classroom.shift', 'schoolYear'])
            ->where('school_year_id', $schoolYear->id)
            ->whereHas('student');

        if (! empty($filters['classroom_id']) || ! empty($filters['educational_level_id']) || ! empty($filters['shift_id'])) {
            $query->whereHas('classroom', function ($cq) use ($filters) {
                if (! empty($filters['classroom_id'])) {
                    $cq->where('id', (int) $filters['classroom_id']);
                }
                if (! empty($filters['educational_level_id'])) {
                    $cq->where('educational_level_id', (int) $filters['educational_level_id']);
                }
                if (! empty($filters['shift_id'])) {
                    $cq->where('school_shift_id', (int) $filters['shift_id']);
                }
            });
        }

        return $query->orderByDesc('enrolled_at')->orderByDesc('id')->get();
    }

    protected function hasShiftToleranceExpired(Carbon $nowLima, ?SchoolShift $shift, ?Institution $institution): bool
    {
        $startTime = $shift?->start_time ?? '08:00:00';
        $normalized = strlen($startTime) === 5 ? $startTime.':00' : $startTime;
        $tolerance = $shift?->custom_tolerance_minutes ?? $institution?->entry_tolerance_minutes ?? 10;

        $limit = Carbon::parse($nowLima->toDateString().' '.$normalized, 'America/Lima')->addMinutes($tolerance);

        return $nowLima->greaterThan($limit);
    }
}
