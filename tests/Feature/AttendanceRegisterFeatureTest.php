<?php

use App\Models\User;
use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Enums\UnclosedDeparturePolicy;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceGate;
use App\Modules\Attendance\Services\AttendanceService;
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
use App\Modules\QrIdentification\Actions\GenerateStudentQr;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-05-08 15:00:00', 'America/Lima'));

    $this->admin = User::factory()->create([
        'role' => 'admin',
        'permissions' => ['*'],
    ]);

    $this->viewer = User::factory()->create([
        'role' => 'teacher',
        'permissions' => ['attendance_register.view', 'attendance_register.view_student', 'attendance_register.view_history'],
    ]);

    $this->unauthorized = User::factory()->create([
        'role' => 'scanner_only',
        'permissions' => ['attendance.scan'],
    ]);

    $this->gate = AttendanceGate::create([
        'name' => 'Puerta Central',
        'code' => 'GATE-REG-01',
        'location' => 'Acceso Principal',
        'is_active' => true,
    ]);

    $this->year = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        [
            'starts_at' => '2026-03-02',
            'ends_at' => '2026-12-18',
            'status' => 'ACTIVE',
            'is_current' => true,
            'is_active' => true,
        ]
    );

    $this->calendar = SchoolCalendar::firstOrCreate(
        ['school_year_id' => $this->year->id, 'status' => 'ACTIVE'],
        ['name' => 'Calendario Oficial 2026']
    );

    $this->institution = Institution::firstOrCreate(
        ['name' => 'I.E. Emblemática Perú'],
        [
            'country' => 'Perú',
            'address' => 'Av. Arequipa 1000',
            'entry_tolerance_minutes' => 10,
            'early_exit_tolerance_minutes' => 15,
            'unclosed_departure_policy' => UnclosedDeparturePolicy::AUTO_RESOLVE_NEXT_DAY_ENTRY,
            'is_active' => true,
        ]
    );
    $this->institution->update(['entry_tolerance_minutes' => 10]);

    $this->levelSec = EducationalLevel::firstOrCreate(
        ['code' => 'SEC-REG'],
        ['name' => 'Secundaria', 'order' => 3, 'is_active' => true]
    );

    $this->levelPrim = EducationalLevel::firstOrCreate(
        ['code' => 'PRIM-REG'],
        ['name' => 'Primaria', 'order' => 2, 'is_active' => true]
    );

    $this->gradeSec = Grade::firstOrCreate(
        ['educational_level_id' => $this->levelSec->id, 'code' => 'SEC-3-REG'],
        ['name' => '3ro Secundaria', 'display_order' => 3, 'is_active' => true]
    );

    $this->gradePrim = Grade::firstOrCreate(
        ['educational_level_id' => $this->levelPrim->id, 'code' => 'PRIM-4-REG'],
        ['name' => '4to Primaria', 'display_order' => 4, 'is_active' => true]
    );

    $this->shiftMorning = SchoolShift::firstOrCreate(
        ['code' => 'MANANA-REG'],
        [
            'name' => 'Mañana',
            'start_time' => '07:30',
            'end_time' => '13:30',
            'is_active' => true,
        ]
    );

    $this->classroomSecA = Classroom::firstOrCreate(
        ['grade_id' => $this->gradeSec->id, 'section' => 'A'],
        [
            'educational_level_id' => $this->levelSec->id,
            'school_shift_id' => $this->shiftMorning->id,
            'grade' => '3ro',
            'capacity' => 30,
            'is_active' => true,
        ]
    );

    $this->classroomSecB = Classroom::firstOrCreate(
        ['grade_id' => $this->gradeSec->id, 'section' => 'B'],
        [
            'educational_level_id' => $this->levelSec->id,
            'school_shift_id' => $this->shiftMorning->id,
            'grade' => '3ro',
            'capacity' => 30,
            'is_active' => true,
        ]
    );

    $this->classroomPrimA = Classroom::firstOrCreate(
        ['grade_id' => $this->gradePrim->id, 'section' => 'A'],
        [
            'educational_level_id' => $this->levelPrim->id,
            'school_shift_id' => $this->shiftMorning->id,
            'grade' => '4to',
            'capacity' => 30,
            'is_active' => true,
        ]
    );

    $this->studentPunctual = Student::create([
        'code' => 'REG-001',
        'first_name' => 'Mateo',
        'last_name' => 'Quispe',
        'document_type' => 'DNI',
        'document_number' => '70000001',
        'status' => StudentStatus::Active,
    ]);

    $this->studentTardy = Student::create([
        'code' => 'REG-002',
        'first_name' => 'Lucía',
        'last_name' => 'Mendoza',
        'document_type' => 'DNI',
        'document_number' => '70000002',
        'status' => StudentStatus::Active,
    ]);

    $this->studentAbsent = Student::create([
        'code' => 'REG-003',
        'first_name' => 'Sebastián',
        'last_name' => 'Rojas',
        'document_type' => 'DNI',
        'document_number' => '70000003',
        'status' => StudentStatus::Active,
    ]);

    StudentEnrollment::create([
        'student_id' => $this->studentPunctual->id,
        'classroom_id' => $this->classroomSecA->id,
        'school_year_id' => $this->year->id,
        'status' => EnrollmentStatus::Active,
        'enrolled_at' => '2026-03-02',
    ]);

    StudentEnrollment::create([
        'student_id' => $this->studentTardy->id,
        'classroom_id' => $this->classroomSecA->id,
        'school_year_id' => $this->year->id,
        'status' => EnrollmentStatus::Active,
        'enrolled_at' => '2026-03-02',
    ]);

    StudentEnrollment::create([
        'student_id' => $this->studentAbsent->id,
        'classroom_id' => $this->classroomPrimA->id,
        'school_year_id' => $this->year->id,
        'status' => EnrollmentStatus::Active,
        'enrolled_at' => '2026-03-02',
    ]);

    $qrGenerator = app(GenerateStudentQr::class);
    $this->qr1 = $qrGenerator->execute($this->studentPunctual, $this->admin)['plainToken'];
    $this->qr2 = $qrGenerator->execute($this->studentTardy, $this->admin)['plainToken'];
    $this->qr3 = $qrGenerator->execute($this->studentAbsent, $this->admin)['plainToken'];

    $this->attendanceEngine = app(AttendanceService::class);
});

afterEach(function () {
    Carbon::setTestNow();
});

test('queries daily register and dashboard with combined filters and tolerance window rules', function () {
    // On 2026-05-08 (Friday):
    // Student 1 enters punctually at 07:28 and is still INSIDE
    $this->attendanceEngine->processScan(
        qrToken: $this->qr1,
        eventType: AttendanceEventType::ENTRY,
        idempotencyKey: (string) Str::uuid(),
        gateId: $this->gate->id,
        operator: $this->admin,
        occurredAt: Carbon::parse('2026-05-08 07:28:00', 'America/Lima')->setTimezone('UTC')
    );

    // Student 2 enters tardy at 07:50 (+20 min late) and leaves at 13:35
    $this->attendanceEngine->processScan(
        qrToken: $this->qr2,
        eventType: AttendanceEventType::ENTRY,
        idempotencyKey: (string) Str::uuid(),
        gateId: $this->gate->id,
        operator: $this->admin,
        occurredAt: Carbon::parse('2026-05-08 07:50:00', 'America/Lima')->setTimezone('UTC')
    );
    $this->attendanceEngine->processScan(
        qrToken: $this->qr2,
        eventType: AttendanceEventType::EXIT,
        idempotencyKey: (string) Str::uuid(),
        gateId: $this->gate->id,
        operator: $this->admin,
        occurredAt: Carbon::parse('2026-05-08 13:35:00', 'America/Lima')->setTimezone('UTC')
    );

    // 1. At 15:00 Lima, tolerance (07:40) has expired -> Student 3 is ABSENT
    $this->actingAs($this->admin)
        ->get(route('attendance-register.dashboard', ['date' => '2026-05-08']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('attendance-register/Dashboard')
            ->where('stats.total_enrolled', 3)
            ->where('stats.with_entry', 2)
            ->where('stats.with_exit', 1)
            ->where('stats.currently_inside', 1)
            ->where('stats.tardy_count', 1)
            ->where('stats.absent_count', 1)
        );

    // 2. Filter daily register by Secondary level -> only 2 students
    $this->actingAs($this->admin)
        ->get(route('attendance-register.daily', [
            'date' => '2026-05-08',
            'educational_level_id' => $this->levelSec->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('attendance-register/Daily')
            ->has('records.data', 2)
        );

    // 3. Before tolerance expires (07:35 Lima, limit 07:40), student without entry is PENDING_REVIEW, NOT ABSENT
    Carbon::setTestNow(Carbon::parse('2026-05-08 07:35:00', 'America/Lima'));

    $this->actingAs($this->admin)
        ->get(route('attendance-register.daily', [
            'date' => '2026-05-08',
            'educational_level_id' => $this->levelPrim->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('records.data.0.attendance_status', 'PENDING_REVIEW')
        );
});

test('computes individual history excluding holidays and weekends from attendance percentage', function () {
    // Week of 2026-05-04 (Mon) to 2026-05-08 (Fri) = 5 weekdays.
    // Mark Wednesday 2026-05-06 as an official holiday affecting attendance -> 4 effective school days!
    SchoolCalendarEvent::create([
        'school_calendar_id' => $this->calendar->id,
        'title' => 'Feriado Institucional',
        'event_type' => 'HOLIDAY',
        'start_date' => '2026-05-06',
        'end_date' => '2026-05-06',
        'affects_attendance' => true,
        'is_active' => true,
    ]);

    // Student attends Monday (on time), Tuesday (tardy), Thursday (on time), absent Friday -> 3 attended out of 4 school days = 75.0%
    foreach (['2026-05-04 07:25:00', '2026-05-05 07:50:00', '2026-05-07 07:29:00'] as $dt) {
        $this->attendanceEngine->processScan(
            qrToken: $this->qr1,
            eventType: AttendanceEventType::ENTRY,
            idempotencyKey: (string) Str::uuid(),
            gateId: $this->gate->id,
            operator: $this->admin,
            occurredAt: Carbon::parse($dt, 'America/Lima')->setTimezone('UTC')
        );
    }

    $this->actingAs($this->admin)
        ->get(route('attendance-register.students.history', [
            'student' => $this->studentPunctual->id,
            'period_type' => 'custom',
            'date_from' => '2026-05-02', // Includes Sat/Sun + Wed Holiday
            'date_to' => '2026-05-08',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('attendance-register/StudentHistory')
            ->where('summary.school_days', 4)
            ->where('summary.present_days', 3)
            ->where('summary.tardy_days', 1)
            ->where('summary.absent_days', 1)
            ->where('summary.attendance_percentage', 75)
        );

    // Full school_year period returns all 12 months (365 days in 2026) while keeping percentage limited to elapsed school days
    $this->actingAs($this->admin)
        ->get(route('attendance-register.students.history', [
            'student' => $this->studentPunctual->id,
            'period_type' => 'school_year',
            'school_year_id' => $this->year->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('attendance-register/StudentHistory')
            ->where('period.start_date', '2026-01-01')
            ->where('period.end_date', '2026-12-31')
            ->has('days', 365)
            ->where('summary.present_days', 3)
            ->where('summary.tardy_days', 1)
        );
});

test('manages justifications with private documents and never mutates original attendance_events', function () {
    Storage::fake('local');

    $eventCountBefore = AttendanceEvent::count();
    $pdfFile = UploadedFile::fake()->create('descanso_medico.pdf', 150, 'application/pdf');

    // 1. Create PENDING justification for 2026-05-08
    $this->actingAs($this->admin)
        ->post(route('attendance-register.justifications.store'), [
            'student_id' => $this->studentAbsent->id,
            'start_date' => '2026-05-08',
            'end_date' => '2026-05-08',
            'justification_type' => AttendanceJustificationType::ILLNESS->value,
            'reason' => 'Infección respiratoria aguda',
            'description' => 'Certificado médico CMP adjunto',
            'document' => $pdfFile,
        ])
        ->assertRedirect();

    $justification = AttendanceJustification::firstOrFail();
    expect($justification->status)->toBe(AttendanceJustificationStatus::PENDING)
        ->and($justification->document_path)->not->toBeNull();

    Storage::disk('local')->assertExists($justification->document_path);

    // While PENDING, daily status is PENDING_REVIEW (not JUSTIFIED yet)
    $this->actingAs($this->admin)
        ->get(route('attendance-register.daily', [
            'date' => '2026-05-08',
            'code' => $this->studentAbsent->code,
        ]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('records.data.0.attendance_status', 'PENDING_REVIEW')
        );

    // 2. Approve justification -> daily status becomes JUSTIFIED, attendance_events untouched
    $this->actingAs($this->admin)
        ->post(route('attendance-register.justifications.approve', $justification), [
            'review_notes' => 'Documento validado por subdirección.',
        ])
        ->assertRedirect();

    expect($justification->fresh()->status)->toBe(AttendanceJustificationStatus::APPROVED)
        ->and(AttendanceEvent::count())->toBe($eventCountBefore);

    $this->actingAs($this->admin)
        ->get(route('attendance-register.daily', [
            'date' => '2026-05-08',
            'code' => $this->studentAbsent->code,
        ]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('records.data.0.attendance_status', 'JUSTIFIED')
        );

    // 3. Protected document download works for authorized viewer and returns 403 for unauthorized user
    $this->actingAs($this->viewer)
        ->get(route('attendance-register.justifications.document', $justification))
        ->assertOk();

    $this->actingAs($this->unauthorized)
        ->get(route('attendance-register.justifications.document', $justification))
        ->assertForbidden();
});

test('handles incidents lifecycle and administrative corrections with strict sequence validation', function () {
    // 1. Create and resolve an incident
    $this->actingAs($this->admin)
        ->post(route('attendance-register.incidents.store'), [
            'student_id' => $this->studentPunctual->id,
            'incident_date' => '2026-05-08',
            'incident_type' => AttendanceIncidentType::ENTRY_WITHOUT_EXIT->value,
            'description' => 'El alumno olvidó pasar su carnet a la salida.',
        ])
        ->assertRedirect();

    $incident = AttendanceIncident::firstOrFail();
    expect($incident->status)->toBe(AttendanceIncidentStatus::OPEN);

    $this->actingAs($this->admin)
        ->patch(route('attendance-register.incidents.update', $incident), [
            'status' => AttendanceIncidentStatus::RESOLVED->value,
            'resolution_notes' => 'Verificado con tutor de aula.',
        ])
        ->assertRedirect();

    expect($incident->fresh()->status)->toBe(AttendanceIncidentStatus::RESOLVED)
        ->and($incident->fresh()->resolved_by)->toBe($this->admin->id);

    // 2. Register manual ENTRY correction via AttendanceCorrectionService
    $this->actingAs($this->admin)
        ->post(route('attendance-register.corrections.store'), [
            'student_id' => $this->studentPunctual->id,
            'event_type' => 'ENTRY',
            'date' => '2026-05-08',
            'time' => '07:32',
            'gate_id' => $this->gate->id,
            'reason' => 'Contingencia eléctrica en puerta principal.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $manualEntry = AttendanceEvent::where('student_id', $this->studentPunctual->id)->firstOrFail();
    expect($manualEntry->source)->toBe('ADMIN_CORRECTION');

    // 3. Attempting a second consecutive ENTRY on the same day must be rejected and rolled back
    $this->actingAs($this->admin)
        ->post(route('attendance-register.corrections.store'), [
            'student_id' => $this->studentPunctual->id,
            'event_type' => 'ENTRY',
            'date' => '2026-05-08',
            'time' => '08:15',
            'gate_id' => $this->gate->id,
            'reason' => 'Intento duplicado inválido.',
        ])
        ->assertSessionHasErrors('reason');

    expect(AttendanceEvent::where('student_id', $this->studentPunctual->id)->valid()->count())->toBe(1);

    // 4. Voiding the event keeps the original row in DB and adds a VOID adjustment
    $this->actingAs($this->admin)
        ->post(route('attendance-register.events.void', $manualEntry), [
            'reason' => 'Se registró al alumno equivocado por homonimia.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(AttendanceEvent::find($manualEntry->id))->not->toBeNull()
        ->and($manualEntry->fresh()->is_voided)->toBeTrue();
});

test('respects mid-year classroom transfers and school year boundaries', function () {
    // Student 1 was in 3ro "A" from 2026-03-02 to 2026-05-01, then transferred to 3ro "B" on 2026-05-01
    StudentEnrollment::where('student_id', $this->studentPunctual->id)->update([
        'status' => EnrollmentStatus::Transferred,
        'withdrawn_at' => '2026-05-01',
    ]);

    StudentEnrollment::create([
        'student_id' => $this->studentPunctual->id,
        'classroom_id' => $this->classroomSecB->id,
        'school_year_id' => $this->year->id,
        'status' => EnrollmentStatus::Active,
        'enrolled_at' => '2026-05-01',
    ]);

    // Querying April 2026 -> Student appears in Section "A"
    $this->actingAs($this->admin)
        ->get(route('attendance-register.daily', [
            'date' => '2026-04-15',
            'code' => $this->studentPunctual->code,
        ]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('records.data.0.section', 'A')
        );

    // Querying May 2026 -> Student appears in Section "B"
    $this->actingAs($this->admin)
        ->get(route('attendance-register.daily', [
            'date' => '2026-05-08',
            'code' => $this->studentPunctual->code,
        ]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('records.data.0.section', 'B')
        );
});

test('exports attendance reports in xlsx, csv, and pdf formats and enforces granular permissions', function () {
    // Exports succeed for admin
    foreach (['xlsx', 'csv', 'pdf'] as $format) {
        $this->actingAs($this->admin)
            ->get(route('attendance-register.reports.export', [
                'report_type' => 'monthly',
                'month' => '2026-05',
                'format' => $format,
            ]))
            ->assertOk();
    }

    // Viewer can consult daily register & student detail, but gets 403 on corrections and exports
    $this->actingAs($this->viewer)
        ->get(route('attendance-register.daily'))
        ->assertOk();

    $this->actingAs($this->viewer)
        ->get(route('attendance-register.students.show', $this->studentPunctual))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('attendance-register/StudentDetail')
            ->has('gates', 1)
            ->where('gates.0.code', 'GATE-REG-01')
            ->where('gates.0.location', 'Acceso Principal')
        );

    $this->actingAs($this->viewer)
        ->post(route('attendance-register.corrections.store'), [
            'student_id' => $this->studentPunctual->id,
            'event_type' => 'ENTRY',
            'date' => '2026-05-08',
            'time' => '07:30',
            'gate_id' => $this->gate->id,
            'reason' => 'Intento sin permiso.',
        ])
        ->assertForbidden();

    $this->actingAs($this->unauthorized)
        ->get(route('attendance-register.dashboard'))
        ->assertForbidden();
});

test('enforces student history domain rules for pending reviews, multi-year enrollments, and edge ranges', function () {
    // Week of 2026-05-04 (Mon) to 2026-05-08 (Fri):
    // Mon 05-04: Present on time
    $this->attendanceEngine->processScan(
        qrToken: $this->qr1,
        eventType: AttendanceEventType::ENTRY,
        idempotencyKey: (string) Str::uuid(),
        gateId: $this->gate->id,
        operator: $this->admin,
        occurredAt: Carbon::parse('2026-05-04 07:25:00', 'America/Lima')->setTimezone('UTC')
    );

    // Tue 05-05: Approved justification -> JUSTIFIED (counts in effective_percentage, excluded from absent_days)
    AttendanceJustification::create([
        'student_id' => $this->studentPunctual->id,
        'school_year_id' => $this->year->id,
        'start_date' => '2026-05-05',
        'end_date' => '2026-05-05',
        'justification_type' => AttendanceJustificationType::ILLNESS,
        'reason' => 'Descanso médico aprobado',
        'status' => AttendanceJustificationStatus::APPROVED,
        'registered_by' => $this->admin->id,
        'reviewed_by' => $this->admin->id,
        'reviewed_at' => now(),
    ]);

    // Wed 05-06: PENDING justification -> PENDING_REVIEW (must NOT count as ABSENT while under review)
    AttendanceJustification::create([
        'student_id' => $this->studentPunctual->id,
        'school_year_id' => $this->year->id,
        'start_date' => '2026-05-06',
        'end_date' => '2026-05-06',
        'justification_type' => AttendanceJustificationType::MEDICAL_APPOINTMENT,
        'reason' => 'Solicitud pendiente de revisión',
        'status' => AttendanceJustificationStatus::PENDING,
        'registered_by' => $this->admin->id,
    ]);

    // Thu 05-07: OPEN incident without entry -> PENDING_REVIEW
    AttendanceIncident::create([
        'student_id' => $this->studentPunctual->id,
        'school_year_id' => $this->year->id,
        'incident_date' => '2026-05-07',
        'incident_type' => AttendanceIncidentType::PENDING_REVIEW,
        'status' => AttendanceIncidentStatus::OPEN,
        'description' => 'Verificación de ingreso manual en curso',
        'reported_by' => $this->admin->id,
    ]);

    // Fri 05-08: No entry, no justification, tolerance expired (15:00 Lima) -> ABSENT
    // Also pass inverted custom range (date_from > date_to) to verify auto-swap!
    $this->actingAs($this->admin)
        ->get(route('attendance-register.students.history', [
            'student' => $this->studentPunctual->id,
            'period_type' => 'custom',
            'date_from' => '2026-05-08',
            'date_to' => '2026-05-04',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('attendance-register/StudentHistory')
            ->where('period.start_date', '2026-05-04')
            ->where('period.end_date', '2026-05-08')
            ->where('summary.school_days', 3) // Mon (Present) + Tue (Justified) + Fri (Absent)
            ->where('summary.present_days', 1)
            ->where('summary.justified_days', 1)
            ->where('summary.absent_days', 1)
            ->where('summary.pending_days', 2) // Wed + Thu
            ->where('summary.attendance_percentage', 33.3)
            ->where('summary.effective_percentage', 66.7)
            ->where('days.2.status', 'PENDING_REVIEW')
            ->where('days.3.status', 'PENDING_REVIEW')
        );

    // Unenrolled school year (2024): must NOT leak 2026 classroom and must return null percentage (not 100%)
    $year2024 = SchoolYear::create([
        'name' => '2024',
        'starts_at' => '2024-03-04',
        'ends_at' => '2024-12-20',
        'status' => 'ARCHIVED',
        'is_current' => false,
        'is_active' => false,
    ]);

    $this->actingAs($this->admin)
        ->get(route('attendance-register.students.history', [
            'student' => $this->studentPunctual->id,
            'period_type' => 'school_year',
            'school_year_id' => $year2024->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('student.has_enrollment_in_year', false)
            ->where('student.classroom_name', 'SIN AULA EN ESTE AÑO')
            ->where('summary.school_days', 0)
            ->where('summary.attendance_percentage', null)
            ->where('summary.effective_percentage', null)
        );

    // Closed 2025 school year where withdrawn_at equals schoolYear->ends_at (2025-12-19):
    // must include the closing day 2025-12-19 AND StudentDetail must auto-resolve 2025 by date!
    $year2025 = SchoolYear::create([
        'name' => '2025',
        'starts_at' => '2025-03-03',
        'ends_at' => '2025-12-19',
        'status' => 'CLOSED',
        'is_current' => false,
        'is_active' => false,
    ]);

    StudentEnrollment::create([
        'student_id' => $this->studentPunctual->id,
        'classroom_id' => $this->classroomSecB->id,
        'school_year_id' => $year2025->id,
        'status' => EnrollmentStatus::Transferred,
        'enrolled_at' => '2025-03-03',
        'withdrawn_at' => '2025-12-19',
    ]);

    $this->actingAs($this->admin)
        ->get(route('attendance-register.students.history', [
            'student' => $this->studentPunctual->id,
            'period_type' => 'daily',
            'date' => '2025-12-19',
            'school_year_id' => $year2025->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('student.has_enrollment_in_year', true)
            ->where('summary.school_days', 1)
            ->where('days.0.status', 'ABSENT')
        );

    $this->actingAs($this->admin)
        ->get(route('attendance-register.students.show', [
            'student' => $this->studentPunctual->id,
            'date' => '2025-12-19',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('student.school_year_name', '2025')
            ->where('is_school_day', true)
        );
});

test('enforces cross-module domain invariants across withdrawal, enrollment gate checks, unclosed reconciliation, and overlapping justifications', function () {
    // 1. Unenrolled active student cannot scan QR at gate when active school year exists
    $unenrolledStudent = Student::create([
        'code' => 'REG-UNENROLLED',
        'first_name' => 'Camila',
        'last_name' => 'SinAula',
        'status' => StudentStatus::Active,
    ]);
    $unenrolledQr = app(GenerateStudentQr::class)->execute($unenrolledStudent, $this->admin)['plainToken'];

    $scanUnenrolled = $this->attendanceEngine->processScan(
        qrToken: $unenrolledQr,
        eventType: AttendanceEventType::ENTRY,
        idempotencyKey: (string) Str::uuid(),
        gateId: $this->gate->id,
        operator: $this->admin
    );
    expect($scanUnenrolled->success)->toBeFalse()
        ->and($scanUnenrolled->rejectReason?->value)->toBe('STUDENT_NOT_ENROLLED');

    // 2. Previous day unclosed entry reconciled via CLI creates OPEN incident, and manual EXIT correction resolves both!
    $entryYesterday = $this->attendanceEngine->processScan(
        qrToken: $this->qr1,
        eventType: AttendanceEventType::ENTRY,
        idempotencyKey: (string) Str::uuid(),
        gateId: $this->gate->id,
        operator: $this->admin,
        occurredAt: Carbon::parse('2026-05-07 07:25:00', 'America/Lima')->setTimezone('UTC')
    );
    expect($entryYesterday->success)->toBeTrue();

    $this->artisan('attendance:close-pending-departures', ['--date' => '2026-05-07'])
        ->assertSuccessful();

    $unclosedEvent = $entryYesterday->event->fresh();
    $openIncident = AttendanceIncident::where('student_id', $this->studentPunctual->id)
        ->whereDate('incident_date', '2026-05-07')
        ->where('incident_type', AttendanceIncidentType::ENTRY_WITHOUT_EXIT)
        ->first();

    expect($unclosedEvent->is_unclosed)->toBeTrue()
        ->and($openIncident)->not->toBeNull()
        ->and($openIncident->status)->toBe(AttendanceIncidentStatus::OPEN);

    // Admin regularizes the missing exit on 2026-05-07 -> clears is_unclosed and auto-resolves the incident!
    $this->actingAs($this->admin)
        ->post(route('attendance-register.corrections.store'), [
            'student_id' => $this->studentPunctual->id,
            'event_type' => 'EXIT',
            'date' => '2026-05-07',
            'time' => '13:35',
            'gate_id' => $this->gate->id,
            'reason' => 'Salida verificada con cuaderno de ocurrencias de portería.',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($unclosedEvent->fresh()->is_unclosed)->toBeFalse()
        ->and($openIncident->fresh()->status)->toBe(AttendanceIncidentStatus::RESOLVED);

    // 3. Overlapping PENDING/APPROVED justifications for the same student are rejected
    $this->actingAs($this->admin)
        ->post(route('attendance-register.justifications.store'), [
            'student_id' => $this->studentAbsent->id,
            'start_date' => '2026-05-06',
            'end_date' => '2026-05-08',
            'justification_type' => AttendanceJustificationType::ILLNESS->value,
            'reason' => 'Descanso médico de 3 días',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->post(route('attendance-register.justifications.store'), [
            'student_id' => $this->studentAbsent->id,
            'start_date' => '2026-05-08',
            'end_date' => '2026-05-08',
            'justification_type' => AttendanceJustificationType::FAMILY_REASON->value,
            'reason' => 'Solicitud duplicada superpuesta',
        ])
        ->assertSessionHasErrors(['start_date']);

    // 4. Changing student status to WITHDRAWN closes active enrollment (freeing capacity) and revokes active QR
    grantMembership($this->admin, $this->institution, 'assistant');
    DB::table('institution_user')
        ->where('user_id', $this->admin->id)
        ->where('institution_id', $this->institution->id)
        ->update(['permissions' => json_encode(['students.change_status'])]);
    $this->year->forceFill(['institution_id' => $this->institution->id])->save();
    $this->studentTardy->forceFill(['institution_id' => $this->institution->id])->save();
    StudentEnrollment::where('student_id', $this->studentTardy->id)
        ->where('school_year_id', $this->year->id)
        ->update(['institution_id' => $this->institution->id]);

    $this->actingAs($this->admin)
        ->patch(route('students.status.update', $this->studentTardy), [
            'status' => 'WITHDRAWN',
            'reason' => 'Traslado oficial SIAGIE a otra institución educativa',
        ])
        ->assertSessionHasNoErrors();

    $withdrawnEnrollment = StudentEnrollment::where('student_id', $this->studentTardy->id)
        ->where('school_year_id', $this->year->id)
        ->firstOrFail();

    expect($this->studentTardy->fresh()->status)->toBe(StudentStatus::Withdrawn)
        ->and($withdrawnEnrollment->status)->toBe(EnrollmentStatus::Withdrawn)
        ->and($withdrawnEnrollment->withdrawn_at?->toDateString())->toBe('2026-05-08')
        ->and($this->studentTardy->fresh()->hasActiveQr())->toBeFalse();
});
