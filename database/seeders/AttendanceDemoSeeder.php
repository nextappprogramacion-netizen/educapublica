<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Attendance\Enums\AttendanceAdjustmentType;
use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Enums\AttendanceScheduleStatus;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceEventAdjustment;
use App\Modules\Attendance\Models\AttendanceGate;
use App\Modules\AttendanceRegister\Enums\AttendanceIncidentStatus;
use App\Modules\AttendanceRegister\Enums\AttendanceIncidentType;
use App\Modules\AttendanceRegister\Enums\AttendanceJustificationStatus;
use App\Modules\AttendanceRegister\Enums\AttendanceJustificationType;
use App\Modules\AttendanceRegister\Models\AttendanceIncident;
use App\Modules\AttendanceRegister\Models\AttendanceJustification;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Grade;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolCalendar;
use App\Modules\InstitutionalManagement\Models\SchoolCalendarEvent;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\QrIdentification\Enums\BatchStatus;
use App\Modules\QrIdentification\Models\QrIssuanceBatch;
use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class AttendanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ensure existing users have admin role/permissions in local dev so all modules are accessible
        User::query()->whereNull('role')->orWhere('role', '')->update([
            'role' => 'admin',
            'permissions' => json_encode(['*']),
        ]);

        $admin = User::where('role', 'admin')->first() ?? User::first() ?? User::factory()->create([
            'name' => 'DIRECTOR ADMINISTRADOR',
            'email' => 'admin@educa.pe',
            'role' => 'admin',
            'permissions' => ['*'],
        ]);

        if ($admin->role !== 'admin') {
            $admin->update([
                'role' => 'admin',
                'permissions' => ['*'],
            ]);
        }

        // 2. Persist uppercase normalization on all existing Institutional records
        foreach ([
            Institution::class,
            EducationalLevel::class,
            Grade::class,
            Classroom::class,
            SchoolShift::class,
            SchoolYear::class,
            SchoolCalendar::class,
            SchoolCalendarEvent::class,
        ] as $modelClass) {
            foreach ($modelClass::all() as $record) {
                $record->save();
            }
        }

        $schoolYear = SchoolYear::where('is_active', true)->first()
            ?? SchoolYear::where('is_current', true)->first()
            ?? SchoolYear::orderByDesc('starts_at')->first();

        $gates = AttendanceGate::where('is_active', true)->orderBy('id')->get();
        if ($gates->isEmpty()) {
            $this->call(AttendanceGateSeeder::class);
            $gates = AttendanceGate::where('is_active', true)->orderBy('id')->get();
        }

        $mainGate = $gates->first();
        $secondaryGate = $gates->skip(1)->first() ?? $mainGate;

        $studentsWithQr = Student::with(['activeQrCode', 'currentEnrollment.classroom.shift'])
            ->where('status', StudentStatus::Active)
            ->whereHas('activeQrCode')
            ->orderBy('id')
            ->get();

        if ($studentsWithQr->isEmpty() || ! $mainGate) {
            return;
        }

        DB::disableQueryLog();

        // 3. Seed QR Issuance Batches so /qr-identification/batches has realistic records
        $initialBatch = QrIssuanceBatch::firstOrCreate(
            ['name' => 'LOTE INICIAL AÑO ESCOLAR 2026 - PRIMARIA Y SECUNDARIA'],
            [
                'total_students' => $studentsWithQr->count(),
                'successful_count' => $studentsWithQr->count(),
                'failed_count' => 0,
                'status' => BatchStatus::COMPLETED,
                'created_by' => $admin->id,
                'started_at' => Carbon::now('America/Lima')->subDays(20)->setTimezone('UTC'),
                'completed_at' => Carbon::now('America/Lima')->subDays(20)->addMinutes(2)->setTimezone('UTC'),
            ]
        );
        if ($initialBatch->total_students !== $studentsWithQr->count()) {
            $initialBatch->update([
                'total_students' => $studentsWithQr->count(),
                'successful_count' => $studentsWithQr->count(),
            ]);
        }

        QrIssuanceBatch::firstOrCreate(
            ['name' => 'LOTE REPOSICIÓN DE CARNETS - NOVIEMBRE 2026'],
            [
                'total_students' => 5,
                'successful_count' => 5,
                'failed_count' => 0,
                'status' => BatchStatus::COMPLETED,
                'created_by' => $admin->id,
                'started_at' => Carbon::now('America/Lima')->subDays(5)->setTimezone('UTC'),
                'completed_at' => Carbon::now('America/Lima')->subDays(5)->addMinute()->setTimezone('UTC'),
            ]
        );

        // 4. Collect recent past school days + target current school day in America/Lima
        $todayLima = Carbon::now('America/Lima')->startOfDay();
        $activeDayLima = $todayLima->copy();
        while ($activeDayLima->isWeekend()) {
            $activeDayLima->subDay();
        }

        $holidayDates = $schoolYear
            ? SchoolCalendarEvent::active()
                ->where('affects_attendance', true)
                ->whereHas('calendar', fn ($q) => $q->where('school_year_id', $schoolYear->id))
                ->get()
                ->flatMap(function (SchoolCalendarEvent $ev): array {
                    $dates = [];
                    $cursor = Carbon::parse($ev->start_date->toDateString(), 'America/Lima');
                    $end = Carbon::parse($ev->end_date->toDateString(), 'America/Lima');
                    while ($cursor->lte($end)) {
                        $dates[] = $cursor->toDateString();
                        $cursor = $cursor->addDay();
                    }

                    return $dates;
                })
                ->unique()
                ->values()
                ->all()
            : [];

        $pastSchoolDays = [];
        $cursor = $activeDayLima->copy()->subDay();
        while (count($pastSchoolDays) < 12) {
            $dStr = $cursor->toDateString();
            if (! $cursor->isWeekend() && ! in_array($dStr, $holidayDates, true)) {
                $pastSchoolDays[] = $dStr;
            }
            $cursor->subDay();
        }
        $pastSchoolDays = array_reverse($pastSchoolDays);

        // 5. Bulk-seed full elapsed school year 2026 (March–October for core cohort + full current month for ALL 1,160 students)
        // AND closed 2025 history so annual, monthly, section, and daily views have rich, fast data across all 40 classrooms
        if ($schoolYear) {
            $monthStartLima = $activeDayLima->copy()->startOfMonth();

            // 5a. Earlier months of 2026 (March up to start of current month) for the first 100 students (including full 1.º Grado "A")
            if ($monthStartLima->gt(Carbon::parse($schoolYear->starts_at->toDateString(), 'America/Lima'))) {
                $this->bulkSeedSchoolYearHistory(
                    schoolYear: $schoolYear,
                    fromDateLima: Carbon::parse($schoolYear->starts_at->toDateString(), 'America/Lima')->startOfDay(),
                    upToDateLima: $monthStartLima->copy()->subDay(),
                    studentsWithQr: $studentsWithQr->take(100)->values(),
                    mainGateId: $mainGate->id,
                    secondaryGateId: $secondaryGate->id,
                    operatorId: $admin->id,
                    holidayDates: $holidayDates
                );
            }

            // 5b. Entire current month up to yesterday for ALL 1,160 enrolled students across all 40 classrooms
            $this->bulkSeedSchoolYearHistory(
                schoolYear: $schoolYear,
                fromDateLima: $monthStartLima,
                upToDateLima: $activeDayLima->copy()->subDay(),
                studentsWithQr: $studentsWithQr,
                mainGateId: $mainGate->id,
                secondaryGateId: $secondaryGate->id,
                operatorId: $admin->id,
                holidayDates: $holidayDates
            );
        }

        $year2025 = SchoolYear::where('name', '2025')->first();
        if ($year2025) {
            $holidays2025 = SchoolCalendarEvent::active()
                ->where('affects_attendance', true)
                ->whereHas('calendar', fn ($q) => $q->where('school_year_id', $year2025->id))
                ->get()
                ->flatMap(function (SchoolCalendarEvent $ev): array {
                    $dates = [];
                    $c = Carbon::parse($ev->start_date->toDateString(), 'America/Lima');
                    $end = Carbon::parse($ev->end_date->toDateString(), 'America/Lima');
                    while ($c->lte($end)) {
                        $dates[] = $c->toDateString();
                        $c = $c->addDay();
                    }

                    return $dates;
                })
                ->unique()
                ->values()
                ->all();

            $this->bulkSeedSchoolYearHistory(
                schoolYear: $year2025,
                fromDateLima: Carbon::parse($year2025->starts_at->toDateString(), 'America/Lima')->startOfDay(),
                upToDateLima: Carbon::parse($year2025->ends_at->toDateString(), 'America/Lima')->startOfDay(),
                studentsWithQr: $studentsWithQr->take(60)->values(),
                mainGateId: $mainGate->id,
                secondaryGateId: $secondaryGate->id,
                operatorId: $admin->id,
                holidayDates: $holidays2025
            );
        }

        // 6. Seed rich movements on activeDayLima (today or latest school day) across ALL 40 classrooms (Morning & Afternoon shifts!)
        $targetDateStr = $activeDayLima->toDateString();
        $todayBulkEvents = [];
        $todayNowIso = Carbon::now('UTC')->toIso8601String();

        foreach ($studentsWithQr->values() as $idx => $student) {
            $qr = $student->activeQrCode;
            if (! $qr) {
                continue;
            }

            $gateId = ($idx % 3 === 0) ? $secondaryGate->id : $mainGate->id;
            $shiftStart = substr((string) ($student->currentEnrollment?->classroom?->shift?->start_time ?? '07:30:00'), 0, 5);
            $shiftEnd = substr((string) ($student->currentEnrollment?->classroom?->shift?->end_time ?? '13:30:00'), 0, 5);

            if ($idx < 8) {
                // Group A: Entered on time AND already exited (LEFT)
                $entryLima = Carbon::parse("{$targetDateStr} {$shiftStart}:00", 'America/Lima')->subMinutes(14 - $idx);
                $exitLima = Carbon::parse("{$targetDateStr} {$shiftEnd}:00", 'America/Lima')->addMinutes(2 + $idx);

                $this->seedEventIfMissing(
                    seedKey: "demo-today-entry-{$student->id}-{$targetDateStr}",
                    studentId: $student->id,
                    qrId: $qr->id,
                    gateId: $gateId,
                    operatorId: $admin->id,
                    type: AttendanceEventType::ENTRY,
                    scheduleStatus: AttendanceScheduleStatus::ON_TIME,
                    minutesLate: 0,
                    occurredUtc: $entryLima->copy()->setTimezone('UTC'),
                    source: 'SCANNER'
                );

                $this->seedEventIfMissing(
                    seedKey: "demo-today-exit-{$student->id}-{$targetDateStr}",
                    studentId: $student->id,
                    qrId: $qr->id,
                    gateId: $gateId,
                    operatorId: $admin->id,
                    type: AttendanceEventType::EXIT,
                    scheduleStatus: AttendanceScheduleStatus::ON_TIME,
                    minutesLate: 0,
                    occurredUtc: $exitLima->copy()->setTimezone('UTC'),
                    source: 'SCANNER'
                );
            } elseif ($idx < 14) {
                // Group B: Entered on time and currently INSIDE the school!
                $entryLima = Carbon::parse("{$targetDateStr} {$shiftStart}:00", 'America/Lima')->subMinutes(10 - ($idx - 8));

                $this->seedEventIfMissing(
                    seedKey: "demo-today-entry-{$student->id}-{$targetDateStr}",
                    studentId: $student->id,
                    qrId: $qr->id,
                    gateId: $gateId,
                    operatorId: $admin->id,
                    type: AttendanceEventType::ENTRY,
                    scheduleStatus: AttendanceScheduleStatus::ON_TIME,
                    minutesLate: 0,
                    occurredUtc: $entryLima->copy()->setTimezone('UTC'),
                    source: 'CAMERA_SCANNER'
                );
            } elseif ($idx < 17) {
                // Group C: Entered TARDY today (+14m, +21m, +28m)
                $lateMins = 14 + ($idx - 14) * 7;
                $entryLima = Carbon::parse("{$targetDateStr} {$shiftStart}:00", 'America/Lima')->addMinutes($lateMins);

                $this->seedEventIfMissing(
                    seedKey: "demo-today-entry-{$student->id}-{$targetDateStr}",
                    studentId: $student->id,
                    qrId: $qr->id,
                    gateId: $mainGate->id,
                    operatorId: $admin->id,
                    type: AttendanceEventType::ENTRY,
                    scheduleStatus: AttendanceScheduleStatus::TARDY,
                    minutesLate: $lateMins,
                    occurredUtc: $entryLima->copy()->setTimezone('UTC'),
                    source: 'SCANNER'
                );
            } elseif ($idx === 17) {
                // Group D: Voided erroneous scan + valid ADMIN_CORRECTION entry
                $voidedEvent = $this->seedEventIfMissing(
                    seedKey: "demo-today-voided-{$student->id}-{$targetDateStr}",
                    studentId: $student->id,
                    qrId: $qr->id,
                    gateId: $mainGate->id,
                    operatorId: $admin->id,
                    type: AttendanceEventType::ENTRY,
                    scheduleStatus: AttendanceScheduleStatus::ON_TIME,
                    minutesLate: 0,
                    occurredUtc: Carbon::parse("{$targetDateStr} 07:10:00", 'America/Lima')->setTimezone('UTC'),
                    source: 'SCANNER'
                );

                AttendanceEventAdjustment::firstOrCreate(
                    [
                        'attendance_event_id' => $voidedEvent->id,
                        'adjustment_type' => AttendanceAdjustmentType::VOID,
                    ],
                    [
                        'reason' => 'Lectura accidental de carnet en mesa de control antes del ingreso real.',
                        'created_by' => $admin->id,
                    ]
                );

                $this->seedEventIfMissing(
                    seedKey: "demo-today-admin-corr-{$student->id}-{$targetDateStr}",
                    studentId: $student->id,
                    qrId: $qr->id,
                    gateId: $mainGate->id,
                    operatorId: $admin->id,
                    type: AttendanceEventType::ENTRY,
                    scheduleStatus: AttendanceScheduleStatus::ON_TIME,
                    minutesLate: 0,
                    occurredUtc: Carbon::parse("{$targetDateStr} 07:34:00", 'America/Lima')->setTimezone('UTC'),
                    source: 'ADMIN_CORRECTION',
                    notes: '[Corrección administrativa] Regularización autorizada tras anulación de lectura previa.'
                );
            } elseif ($idx >= 22 && ($idx % 14 !== 0)) {
                // Group E: Fast bulk today attendance across all remaining classrooms (respecting Morning vs Afternoon shifts!)
                $isTardyToday = ($idx % 9 === 0);
                $lateMinsToday = $isTardyToday ? (12 + ($idx % 16)) : 0;
                $entryIso = ($isTardyToday
                    ? Carbon::parse("{$targetDateStr} {$shiftStart}:00", 'America/Lima')->addMinutes($lateMinsToday)
                    : Carbon::parse("{$targetDateStr} {$shiftStart}:00", 'America/Lima')->subMinutes(18 - ($idx % 18))
                )->setTimezone('UTC')->toIso8601String();

                $todayBulkEvents[] = [
                    'student_id' => $student->id,
                    'student_qr_code_id' => $qr->id,
                    'attendance_gate_id' => $gateId,
                    'operator_id' => $admin->id,
                    'event_type' => AttendanceEventType::ENTRY->value,
                    'schedule_status' => $isTardyToday
                        ? AttendanceScheduleStatus::TARDY->value
                        : AttendanceScheduleStatus::ON_TIME->value,
                    'minutes_late' => $lateMinsToday,
                    'occurred_at' => $entryIso,
                    'idempotency_key' => $this->deterministicUuid("demo-today-entry-{$student->id}-{$targetDateStr}"),
                    'source' => 'SCANNER',
                    'notes' => null,
                    'is_unclosed' => false,
                    'created_at' => $todayNowIso,
                    'updated_at' => $todayNowIso,
                ];

                if ($idx % 2 === 0) {
                    $exitIso = Carbon::parse("{$targetDateStr} {$shiftEnd}:00", 'America/Lima')
                        ->addMinutes(2 + ($idx % 14))
                        ->setTimezone('UTC')
                        ->toIso8601String();

                    $todayBulkEvents[] = [
                        'student_id' => $student->id,
                        'student_qr_code_id' => $qr->id,
                        'attendance_gate_id' => $gateId,
                        'operator_id' => $admin->id,
                        'event_type' => AttendanceEventType::EXIT->value,
                        'schedule_status' => AttendanceScheduleStatus::ON_TIME->value,
                        'minutes_late' => 0,
                        'occurred_at' => $exitIso,
                        'idempotency_key' => $this->deterministicUuid("demo-today-exit-{$student->id}-{$targetDateStr}"),
                        'source' => 'SCANNER',
                        'notes' => null,
                        'is_unclosed' => false,
                        'created_at' => $todayNowIso,
                        'updated_at' => $todayNowIso,
                    ];
                }

                if (count($todayBulkEvents) >= 800) {
                    DB::table('attendance_events')->insertOrIgnore($todayBulkEvents);
                    $todayBulkEvents = [];
                }
            }
            // Indices 18..21 and multiples of 14 intentionally have no entry today -> ABSENT / JUSTIFIED / PENDING_REVIEW!
        }

        if (! empty($todayBulkEvents)) {
            DB::table('attendance_events')->insertOrIgnore($todayBulkEvents);
        }

        // 7. Seed Attendance Justifications (Approved, Pending, Rejected)
        $absentCandidates = $studentsWithQr->slice(18)->values();
        if ($absentCandidates->count() >= 3) {
            $sJustApproved = $absentCandidates->get(0);
            $sJustPending = $absentCandidates->get(1);
            $sJustRejected = $absentCandidates->get(2);

            AttendanceJustification::firstOrCreate(
                [
                    'student_id' => $sJustApproved->id,
                    'start_date' => $targetDateStr,
                    'end_date' => $targetDateStr,
                ],
                [
                    'school_year_id' => $schoolYear?->id,
                    'justification_type' => AttendanceJustificationType::MEDICAL_APPOINTMENT,
                    'reason' => 'Cita médica especializada programada en EsSalud',
                    'description' => 'Constancia de atención pediátrica presentada por la madre de familia en secretaría.',
                    'status' => AttendanceJustificationStatus::APPROVED,
                    'registered_by' => $admin->id,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                    'review_notes' => 'Constancia verificada y aprobada por Subdirección.',
                ]
            );

            AttendanceJustification::firstOrCreate(
                [
                    'student_id' => $sJustPending->id,
                    'start_date' => $targetDateStr,
                    'end_date' => $targetDateStr,
                ],
                [
                    'school_year_id' => $schoolYear?->id,
                    'justification_type' => AttendanceJustificationType::ILLNESS,
                    'reason' => 'Cuadro febril respiratorio reportado por apoderado',
                    'description' => 'Pendiente de adjuntar certificado médico físico.',
                    'status' => AttendanceJustificationStatus::PENDING,
                    'registered_by' => $admin->id,
                ]
            );

            $prevSchoolDay = $pastSchoolDays[count($pastSchoolDays) - 1] ?? $targetDateStr;
            AttendanceJustification::firstOrCreate(
                [
                    'student_id' => $sJustRejected->id,
                    'start_date' => $prevSchoolDay,
                    'end_date' => $prevSchoolDay,
                ],
                [
                    'school_year_id' => $schoolYear?->id,
                    'justification_type' => AttendanceJustificationType::OTHER,
                    'reason' => 'Demora por tráfico vehicular sin sustento documental',
                    'description' => 'Solicitud ingresada fuera del plazo reglamentario.',
                    'status' => AttendanceJustificationStatus::REJECTED,
                    'registered_by' => $admin->id,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                    'review_notes' => 'No procede según reglamento interno al no presentar sustento.',
                ]
            );
        }

        // 8. Seed Attendance Incidents (Open, Under Review, Resolved)
        $incStudent1 = $studentsWithQr->get(8) ?? $studentsWithQr->first();
        $incStudent2 = $studentsWithQr->get(14) ?? $studentsWithQr->first();
        $incStudent3 = $studentsWithQr->get(17) ?? $studentsWithQr->first();

        AttendanceIncident::firstOrCreate(
            [
                'student_id' => $incStudent1->id,
                'incident_date' => $pastSchoolDays[count($pastSchoolDays) - 1] ?? $targetDateStr,
                'incident_type' => AttendanceIncidentType::ENTRY_WITHOUT_EXIT,
            ],
            [
                'school_year_id' => $schoolYear?->id,
                'status' => AttendanceIncidentStatus::OPEN,
                'description' => 'El alumno registró ingreso por Puerta Principal pero omitió pasar su carnet a la hora de salida.',
                'reported_by' => $admin->id,
            ]
        );

        AttendanceIncident::firstOrCreate(
            [
                'student_id' => $incStudent2->id,
                'incident_date' => $targetDateStr,
                'incident_type' => AttendanceIncidentType::PENDING_REVIEW,
            ],
            [
                'school_year_id' => $schoolYear?->id,
                'status' => AttendanceIncidentStatus::UNDER_REVIEW,
                'description' => 'Tardanza reiterada durante la semana; derivado a tutoría y convivencia escolar.',
                'reported_by' => $admin->id,
            ]
        );

        AttendanceIncident::firstOrCreate(
            [
                'student_id' => $incStudent3->id,
                'incident_date' => $targetDateStr,
                'incident_type' => AttendanceIncidentType::ADMIN_CORRECTION,
            ],
            [
                'school_year_id' => $schoolYear?->id,
                'status' => AttendanceIncidentStatus::RESOLVED,
                'description' => 'Anulación de lectura involuntaria en mesa de control y registro de hora exacta de ingreso (07:34).',
                'resolution_notes' => 'Regularizado con visto bueno de coordinación académica.',
                'reported_by' => $admin->id,
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ]
        );

        $this->command?->table(
            ['Módulo / Entidad', 'Total en Base de Datos'],
            [
                ['Institución Activa', Institution::first()?->name ?? '—'],
                ['Años Escolares', (string) SchoolYear::count()],
                ['Niveles / Grados / Turnos', EducationalLevel::count().' / '.Grade::count().' / '.SchoolShift::count()],
                ['Aulas y Secciones', (string) Classroom::count()],
                ['Eventos de Calendario y Feriados', (string) SchoolCalendarEvent::count()],
                ['Alumnos / Matrículas', Student::count().' / '.StudentEnrollment::count()],
                ['Códigos QR / Lotes de Emisión', StudentQrCode::count().' / '.QrIssuanceBatch::count()],
                ['Puertas de Control', (string) AttendanceGate::count()],
                ['Movimientos de Asistencia (Ingresos/Salidas)', (string) AttendanceEvent::count()],
                ['Ajustes Auditados (VOID)', (string) AttendanceEventAdjustment::count()],
                ['Incidencias de Asistencia', (string) AttendanceIncident::count()],
                ['Justificaciones de Inasistencia', (string) AttendanceJustification::count()],
            ]
        );
    }

    /**
     * Fast bulk seeding of a full SchoolYear's elapsed school days (~94% attendance) with approved justifications on sample skips.
     *
     * @param  Collection<int, Student>  $studentsWithQr
     * @param  list<string>  $holidayDates
     */
    protected function bulkSeedSchoolYearHistory(
        SchoolYear $schoolYear,
        Carbon $fromDateLima,
        Carbon $upToDateLima,
        $studentsWithQr,
        int $mainGateId,
        int $secondaryGateId,
        int $operatorId,
        array $holidayDates
    ): void {
        $yearStart = Carbon::parse($schoolYear->starts_at->toDateString(), 'America/Lima')->startOfDay();
        $yearEnd = Carbon::parse($schoolYear->ends_at->toDateString(), 'America/Lima')->startOfDay();
        $rangeStart = $fromDateLima->gt($yearStart) ? $fromDateLima->copy() : $yearStart->copy();
        $rangeEnd = $upToDateLima->lt($yearEnd) ? $upToDateLima->copy() : $yearEnd->copy();

        if ($rangeEnd->lt($rangeStart) || $studentsWithQr->isEmpty()) {
            return;
        }

        $holidayLookup = array_flip($holidayDates);
        $enrollmentsByStudent = StudentEnrollment::with('classroom.shift')
            ->where('school_year_id', $schoolYear->id)
            ->whereIn('student_id', $studentsWithQr->pluck('id')->all())
            ->orderByDesc('enrolled_at')
            ->get()
            ->groupBy('student_id');

        if ($enrollmentsByStudent->isEmpty()) {
            return;
        }

        $yearEndStr = $schoolYear->ends_at->toDateString();
        $nowIso = Carbon::now('UTC')->toIso8601String();
        $bulkEvents = [];
        $skippedDatesByStudent = [];

        $dayCounter = 0;
        foreach (CarbonPeriod::create($rangeStart, $rangeEnd) as $day) {
            $dStr = $day->toDateString();
            if ($day->isWeekend() || isset($holidayLookup[$dStr])) {
                continue;
            }
            $dayCounter++;

            // Precompute common morning/afternoon UTC timestamp slots once per day for fast inner loop execution
            $slots = [
                'MORNING_ON_TIME' => [
                    Carbon::parse("{$dStr} 07:12:00", 'America/Lima')->setTimezone('UTC')->toIso8601String(),
                    Carbon::parse("{$dStr} 07:18:00", 'America/Lima')->setTimezone('UTC')->toIso8601String(),
                    Carbon::parse("{$dStr} 07:24:00", 'America/Lima')->setTimezone('UTC')->toIso8601String(),
                    Carbon::parse("{$dStr} 07:28:00", 'America/Lima')->setTimezone('UTC')->toIso8601String(),
                ],
                'MORNING_TARDY' => [
                    14 => Carbon::parse("{$dStr} 07:44:00", 'America/Lima')->setTimezone('UTC')->toIso8601String(),
                    21 => Carbon::parse("{$dStr} 07:51:00", 'America/Lima')->setTimezone('UTC')->toIso8601String(),
                ],
                'MORNING_EXIT' => [
                    Carbon::parse("{$dStr} 13:32:00", 'America/Lima')->setTimezone('UTC')->toIso8601String(),
                    Carbon::parse("{$dStr} 13:38:00", 'America/Lima')->setTimezone('UTC')->toIso8601String(),
                ],
                'AFTERNOON_ON_TIME' => [
                    Carbon::parse("{$dStr} 13:15:00", 'America/Lima')->setTimezone('UTC')->toIso8601String(),
                    Carbon::parse("{$dStr} 13:23:00", 'America/Lima')->setTimezone('UTC')->toIso8601String(),
                ],
                'AFTERNOON_TARDY' => [
                    15 => Carbon::parse("{$dStr} 13:45:00", 'America/Lima')->setTimezone('UTC')->toIso8601String(),
                    22 => Carbon::parse("{$dStr} 13:52:00", 'America/Lima')->setTimezone('UTC')->toIso8601String(),
                ],
                'AFTERNOON_EXIT' => [
                    Carbon::parse("{$dStr} 18:32:00", 'America/Lima')->setTimezone('UTC')->toIso8601String(),
                    Carbon::parse("{$dStr} 18:39:00", 'America/Lima')->setTimezone('UTC')->toIso8601String(),
                ],
            ];

            foreach ($studentsWithQr->values() as $sIdx => $student) {
                $qr = $student->activeQrCode;
                $studentEnrollments = $enrollmentsByStudent->get($student->id);
                if (! $qr || ! $studentEnrollments || $studentEnrollments->isEmpty()) {
                    continue;
                }

                /** @var StudentEnrollment|null $activeEn */
                $activeEn = $studentEnrollments->first(function (StudentEnrollment $en) use ($dStr, $yearEndStr): bool {
                    $afterStart = ! $en->enrolled_at || $en->enrolled_at->toDateString() <= $dStr;
                    if (! $en->withdrawn_at) {
                        return $afterStart;
                    }
                    $wStr = $en->withdrawn_at->toDateString();
                    $beforeEnd = $wStr >= $yearEndStr ? $dStr <= $wStr : $dStr < $wStr;

                    return $afterStart && $beforeEnd;
                });

                if (! $activeEn) {
                    continue;
                }

                // ~5.5% absence rate across the school year (~1 absence every 18 school days)
                if ((($student->id * 5) + ($dayCounter * 7)) % 18 === 0) {
                    if ($student->id <= 20) {
                        $skippedDatesByStudent[$student->id][] = $dStr;
                    }

                    continue;
                }

                $isAfternoon = str_starts_with((string) ($activeEn->classroom?->shift?->start_time ?? '07:30'), '13');
                $isTardy = (($student->id * 3) + $dayCounter) % 9 === 0;

                if ($isTardy) {
                    $tardyMap = $isAfternoon ? $slots['AFTERNOON_TARDY'] : $slots['MORNING_TARDY'];
                    $lateKeys = array_keys($tardyMap);
                    $minutesLate = $lateKeys[($student->id + $dayCounter) % count($lateKeys)];
                    $entryIso = $tardyMap[$minutesLate];
                } else {
                    $minutesLate = 0;
                    $onTimeList = $isAfternoon ? $slots['AFTERNOON_ON_TIME'] : $slots['MORNING_ON_TIME'];
                    $entryIso = $onTimeList[($student->id + $dayCounter) % count($onTimeList)];
                }

                $exitList = $isAfternoon ? $slots['AFTERNOON_EXIT'] : $slots['MORNING_EXIT'];
                $exitIso = $exitList[($student->id + $dayCounter) % count($exitList)];
                $gateId = ($sIdx % 2 === 0) ? $mainGateId : $secondaryGateId;

                $bulkEvents[] = [
                    'student_id' => $student->id,
                    'student_qr_code_id' => $qr->id,
                    'attendance_gate_id' => $gateId,
                    'operator_id' => $operatorId,
                    'event_type' => AttendanceEventType::ENTRY->value,
                    'schedule_status' => $isTardy
                        ? AttendanceScheduleStatus::TARDY->value
                        : AttendanceScheduleStatus::ON_TIME->value,
                    'minutes_late' => $minutesLate,
                    'occurred_at' => $entryIso,
                    'idempotency_key' => Uuid::uuid5(Uuid::NAMESPACE_OID, "demo-past-entry-{$student->id}-{$dStr}")->toString(),
                    'source' => 'SCANNER',
                    'notes' => null,
                    'is_unclosed' => false,
                    'created_at' => $nowIso,
                    'updated_at' => $nowIso,
                ];

                $bulkEvents[] = [
                    'student_id' => $student->id,
                    'student_qr_code_id' => $qr->id,
                    'attendance_gate_id' => $gateId,
                    'operator_id' => $operatorId,
                    'event_type' => AttendanceEventType::EXIT->value,
                    'schedule_status' => AttendanceScheduleStatus::ON_TIME->value,
                    'minutes_late' => 0,
                    'occurred_at' => $exitIso,
                    'idempotency_key' => Uuid::uuid5(Uuid::NAMESPACE_OID, "demo-past-exit-{$student->id}-{$dStr}")->toString(),
                    'source' => 'SCANNER',
                    'notes' => null,
                    'is_unclosed' => false,
                    'created_at' => $nowIso,
                    'updated_at' => $nowIso,
                ];

                if (count($bulkEvents) >= 800) {
                    DB::table('attendance_events')->insertOrIgnore($bulkEvents);
                    $bulkEvents = [];
                }
            }
        }

        if (! empty($bulkEvents)) {
            DB::table('attendance_events')->insertOrIgnore($bulkEvents);
        }

        // Seed 2 approved justifications per student on their first 8 active students so annual calendars show purple JUSTIFIED days too
        foreach ($studentsWithQr->take(8) as $student) {
            $skips = $skippedDatesByStudent[$student->id] ?? [];
            foreach (array_slice($skips, 0, 2) as $jIdx => $skipDate) {
                AttendanceJustification::firstOrCreate(
                    [
                        'student_id' => $student->id,
                        'start_date' => $skipDate,
                        'end_date' => $skipDate,
                    ],
                    [
                        'school_year_id' => $schoolYear->id,
                        'justification_type' => $jIdx === 0
                            ? AttendanceJustificationType::MEDICAL_APPOINTMENT
                            : AttendanceJustificationType::FAMILY_REASON,
                        'reason' => $jIdx === 0
                            ? 'Atención médica ambulatoria acreditada con constancia'
                            : 'Trámite familiar documentado por apoderado titular',
                        'description' => 'Justificación regularizada y archivada en expediente del estudiante.',
                        'status' => AttendanceJustificationStatus::APPROVED,
                        'registered_by' => $operatorId,
                        'reviewed_by' => $operatorId,
                        'reviewed_at' => now(),
                        'review_notes' => 'Sustento verificado conforme al Reglamento Interno.',
                    ]
                );
            }
        }
    }

    protected function deterministicUuid(string $seedKey): string
    {
        return Uuid::uuid5(Uuid::NAMESPACE_OID, $seedKey)->toString();
    }

    protected function seedEventIfMissing(
        string $seedKey,
        int $studentId,
        int $qrId,
        int $gateId,
        int $operatorId,
        AttendanceEventType $type,
        AttendanceScheduleStatus $scheduleStatus,
        int $minutesLate,
        Carbon $occurredUtc,
        string $source = 'SCANNER',
        ?string $notes = null
    ): AttendanceEvent {
        $uuid = Uuid::uuid5(Uuid::NAMESPACE_OID, $seedKey)->toString();

        return AttendanceEvent::firstOrCreate(
            ['idempotency_key' => $uuid],
            [
                'student_id' => $studentId,
                'student_qr_code_id' => $qrId,
                'attendance_gate_id' => $gateId,
                'operator_id' => $operatorId,
                'event_type' => $type,
                'schedule_status' => $scheduleStatus,
                'minutes_late' => $minutesLate,
                'occurred_at' => $occurredUtc,
                'source' => $source,
                'notes' => $notes,
                'is_unclosed' => false,
            ]
        );
    }
}
