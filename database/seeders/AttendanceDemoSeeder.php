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
use Illuminate\Database\Seeder;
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

        $studentsWithQr = Student::with(['activeQrCode', 'currentEnrollment.classroom'])
            ->where('status', StudentStatus::Active)
            ->whereHas('activeQrCode')
            ->orderBy('id')
            ->get();

        if ($studentsWithQr->isEmpty() || ! $mainGate) {
            return;
        }

        // 3. Seed QR Issuance Batches so /qr-identification/batches has realistic records
        QrIssuanceBatch::firstOrCreate(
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

        // 5. Seed past 12 school days with realistic punctual, tardy, and absent patterns
        foreach ($pastSchoolDays as $dayIdx => $dateStr) {
            foreach ($studentsWithQr->values() as $sIdx => $student) {
                $qr = $student->activeQrCode;
                if (! $qr) {
                    continue;
                }

                // Deterministic skip (~12% absences across days)
                if (($sIdx + $dayIdx * 3) % 9 === 0) {
                    continue;
                }

                $isTardy = ($sIdx + $dayIdx) % 7 === 0;
                $entryMinuteOffset = $isTardy ? (12 + (($sIdx * 3) % 20)) : (($sIdx * 2 + $dayIdx) % 22);
                $entryTimeLima = $isTardy
                    ? Carbon::parse("{$dateStr} 07:30:00", 'America/Lima')->addMinutes($entryMinuteOffset)
                    : Carbon::parse("{$dateStr} 07:15:00", 'America/Lima')->addMinutes($entryMinuteOffset);

                $minutesLate = $isTardy ? $entryMinuteOffset : 0;
                $gateId = ($sIdx % 2 === 0) ? $mainGate->id : $secondaryGate->id;

                $this->seedEventIfMissing(
                    seedKey: "demo-past-entry-{$student->id}-{$dateStr}",
                    studentId: $student->id,
                    qrId: $qr->id,
                    gateId: $gateId,
                    operatorId: $admin->id,
                    type: AttendanceEventType::ENTRY,
                    scheduleStatus: $isTardy ? AttendanceScheduleStatus::TARDY : AttendanceScheduleStatus::ON_TIME,
                    minutesLate: $minutesLate,
                    occurredUtc: $entryTimeLima->copy()->setTimezone('UTC'),
                    source: 'SCANNER'
                );

                $exitTimeLima = Carbon::parse("{$dateStr} 13:30:00", 'America/Lima')->addMinutes(($sIdx * 2) % 18);
                $this->seedEventIfMissing(
                    seedKey: "demo-past-exit-{$student->id}-{$dateStr}",
                    studentId: $student->id,
                    qrId: $qr->id,
                    gateId: $gateId,
                    operatorId: $admin->id,
                    type: AttendanceEventType::EXIT,
                    scheduleStatus: AttendanceScheduleStatus::ON_TIME,
                    minutesLate: 0,
                    occurredUtc: $exitTimeLima->copy()->setTimezone('UTC'),
                    source: 'SCANNER'
                );
            }
        }

        // 6. Seed rich movements on activeDayLima (today or latest school day)
        $targetDateStr = $activeDayLima->toDateString();
        foreach ($studentsWithQr->values() as $idx => $student) {
            $qr = $student->activeQrCode;
            if (! $qr) {
                continue;
            }

            $gateId = ($idx % 3 === 0) ? $secondaryGate->id : $mainGate->id;

            if ($idx < 8) {
                // Group A: Entered on time AND already exited (LEFT)
                $entryLima = Carbon::parse("{$targetDateStr} 07:16:00", 'America/Lima')->addMinutes($idx * 2);
                $exitLima = Carbon::parse("{$targetDateStr} 13:32:00", 'America/Lima')->addMinutes($idx * 2);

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
                $entryLima = Carbon::parse("{$targetDateStr} 07:22:00", 'America/Lima')->addMinutes(($idx - 8) * 3);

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
                $entryLima = Carbon::parse("{$targetDateStr} 07:30:00", 'America/Lima')->addMinutes($lateMins);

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
            }
            // Remaining students (idx >= 18) intentionally have no entry today -> ABSENT / JUSTIFIED / PENDING_REVIEW!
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
