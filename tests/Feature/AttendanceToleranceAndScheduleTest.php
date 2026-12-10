<?php

use App\Models\User;
use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Enums\AttendanceScheduleStatus;
use App\Modules\Attendance\Enums\UnclosedDeparturePolicy;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceGate;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Grade;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolCalendar;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\QrIdentification\Actions\GenerateStudentQr;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Carbon\Carbon;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->operator = User::factory()->create([
        'role' => 'operator',
        'permissions' => ['attendance.scan', 'attendance.register_entry', 'attendance.register_exit'],
    ]);

    $this->admin = User::factory()->create([
        'role' => 'admin',
        'permissions' => ['*'],
    ]);

    // Active gate
    $this->gate = AttendanceGate::create([
        'name' => 'Puerta Principal Norte',
        'code' => 'GATE-TOL-01',
        'is_active' => true,
    ]);

    // Setup active school year & calendar
    $this->year = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        [
            'starts_at' => '2026-03-01',
            'ends_at' => '2026-12-20',
            'status' => 'ACTIVE',
            'is_current' => true,
            'is_active' => true,
        ]
    );

    $this->calendar = SchoolCalendar::firstOrCreate(
        ['school_year_id' => $this->year->id, 'status' => 'ACTIVE'],
        ['name' => 'Calendario Académico 2026']
    );

    // Setup institution with 10 min entry tolerance
    $this->institution = Institution::firstOrCreate(
        ['name' => 'Colegio San Agustín'],
        [
            'country' => 'Perú',
            'address' => 'Av. Javier Prado 123',
            'entry_tolerance_minutes' => 10,
            'early_exit_tolerance_minutes' => 15,
            'unclosed_departure_policy' => UnclosedDeparturePolicy::AUTO_RESOLVE_NEXT_DAY_ENTRY,
            'is_active' => true,
        ]
    );
    $this->institution->update([
        'entry_tolerance_minutes' => 10,
        'early_exit_tolerance_minutes' => 15,
        'unclosed_departure_policy' => UnclosedDeparturePolicy::AUTO_RESOLVE_NEXT_DAY_ENTRY,
    ]);

    // Setup academic hierarchy: Level -> Grade -> Shift -> Classroom
    $this->level = EducationalLevel::firstOrCreate(
        ['code' => 'SEC'],
        ['name' => 'Secundaria', 'order' => 3, 'is_active' => true]
    );

    $this->grade = Grade::firstOrCreate(
        ['educational_level_id' => $this->level->id, 'code' => 'SEC-5'],
        ['name' => '5to Año', 'display_order' => 5, 'is_active' => true]
    );

    // Morning shift 07:30 to 13:30
    $this->shift = SchoolShift::firstOrCreate(
        ['code' => 'MANANA-TOL'],
        [
            'name' => 'Turno Mañana',
            'start_time' => '07:30',
            'end_time' => '13:30',
            'is_active' => true,
        ]
    );

    $this->classroom = Classroom::firstOrCreate(
        ['grade_id' => $this->grade->id, 'section' => 'A'],
        [
            'educational_level_id' => $this->level->id,
            'school_shift_id' => $this->shift->id,
            'grade' => '5to Año',
            'is_active' => true,
        ]
    );

    // Student & QR
    $this->student = Student::create([
        'code' => 'ALU-TOL-001',
        'first_name' => 'Valeria',
        'last_name' => 'Castro',
        'document_type' => 'DNI',
        'document_number' => '78912345',
        'status' => StudentStatus::Active,
    ]);

    StudentEnrollment::create([
        'student_id' => $this->student->id,
        'classroom_id' => $this->classroom->id,
        'school_year_id' => $this->year->id,
        'status' => EnrollmentStatus::Active,
        'enrolled_at' => now(),
    ]);

    $generator = app(GenerateStudentQr::class);
    $this->qrGeneration = $generator->execute($this->student, $this->admin);
    $this->qrToken = $this->qrGeneration['plainToken'];
    $this->qrCode = $this->qrGeneration['qrCode'];

    $this->service = app(AttendanceService::class);
});

test('evaluates entry as ON_TIME within configured tolerance window', function () {
    // Regular Monday: 2026-05-04 at 07:38:00 (Start 07:30 + 10 min tolerance = limit 07:40)
    $scanTime = Carbon::parse('2026-05-04 07:38:00', 'America/Lima')->setTimezone('UTC');

    $result = $this->service->processScan(
        qrToken: $this->qrToken,
        eventType: AttendanceEventType::ENTRY,
        idempotencyKey: (string) Str::uuid(),
        gateId: $this->gate->id,
        operator: $this->operator,
        occurredAt: $scanTime
    );

    expect($result->success)->toBeTrue()
        ->and($result->event->schedule_status)->toBe(AttendanceScheduleStatus::ON_TIME)
        ->and($result->event->minutes_late)->toBe(0)
        ->and($result->payload['schedule_status'])->toBe('ON_TIME');
});

test('evaluates entry as TARDY with exact minutes late when past tolerance window', function () {
    // Monday 2026-05-04 at 07:46:00 (Start 07:30 + 10 min = limit 07:40. 07:46 is 16 mins late)
    $scanTime = Carbon::parse('2026-05-04 07:46:00', 'America/Lima')->setTimezone('UTC');

    $result = $this->service->processScan(
        qrToken: $this->qrToken,
        eventType: AttendanceEventType::ENTRY,
        idempotencyKey: (string) Str::uuid(),
        gateId: $this->gate->id,
        operator: $this->operator,
        occurredAt: $scanTime
    );

    expect($result->success)->toBeTrue()
        ->and($result->event->schedule_status)->toBe(AttendanceScheduleStatus::TARDY)
        ->and($result->event->minutes_late)->toBe(16)
        ->and($result->message)->toContain('TARDANZA');
});

test('honors shift custom tolerance override when configured on shift', function () {
    // Update shift with stricter custom tolerance of 5 mins (limit becomes 07:35 instead of 07:40)
    $this->shift->update(['custom_tolerance_minutes' => 5]);

    // Monday 2026-05-04 at 07:38:00 (past 07:35 limit -> 8 mins late)
    $scanTime = Carbon::parse('2026-05-04 07:38:00', 'America/Lima')->setTimezone('UTC');

    $result = $this->service->processScan(
        qrToken: $this->qrToken,
        eventType: AttendanceEventType::ENTRY,
        idempotencyKey: (string) Str::uuid(),
        gateId: $this->gate->id,
        operator: $this->operator,
        occurredAt: $scanTime
    );

    expect($result->success)->toBeTrue()
        ->and($result->event->schedule_status)->toBe(AttendanceScheduleStatus::TARDY)
        ->and($result->event->minutes_late)->toBe(8);
});

test('evaluates exit as EARLY_DEPARTURE when leaving before early exit tolerance limit', function () {
    // 1. Enter on time at 07:25
    $entryTime = Carbon::parse('2026-05-04 07:25:00', 'America/Lima')->setTimezone('UTC');
    $this->service->processScan(
        qrToken: $this->qrToken,
        eventType: AttendanceEventType::ENTRY,
        idempotencyKey: (string) Str::uuid(),
        gateId: $this->gate->id,
        operator: $this->operator,
        occurredAt: $entryTime
    );

    // 2. Leave at 12:45 (Shift ends at 13:30, early tolerance is 15 min -> early limit is 13:15)
    $exitTime = Carbon::parse('2026-05-04 12:45:00', 'America/Lima')->setTimezone('UTC');
    $exitResult = $this->service->processScan(
        qrToken: $this->qrToken,
        eventType: AttendanceEventType::EXIT,
        idempotencyKey: (string) Str::uuid(),
        gateId: $this->gate->id,
        operator: $this->operator,
        occurredAt: $exitTime
    );

    expect($exitResult->success)->toBeTrue()
        ->and($exitResult->event->schedule_status)->toBe(AttendanceScheduleStatus::EARLY_DEPARTURE);
});

test('auto-resolves unclosed previous day departure when scanning new entry next day', function () {
    // Day 1 (Monday 2026-05-04): Entry registered, but no exit
    $day1Time = Carbon::parse('2026-05-04 07:25:00', 'America/Lima')->setTimezone('UTC');
    $day1Result = $this->service->processScan(
        qrToken: $this->qrToken,
        eventType: AttendanceEventType::ENTRY,
        idempotencyKey: (string) Str::uuid(),
        gateId: $this->gate->id,
        operator: $this->operator,
        occurredAt: $day1Time
    );
    expect($day1Result->success)->toBeTrue();

    // Day 2 (Tuesday 2026-05-05): Student scans ENTRY again
    $day2Time = Carbon::parse('2026-05-05 07:28:00', 'America/Lima')->setTimezone('UTC');
    $day2Result = $this->service->processScan(
        qrToken: $this->qrToken,
        eventType: AttendanceEventType::ENTRY,
        idempotencyKey: (string) Str::uuid(),
        gateId: $this->gate->id,
        operator: $this->operator,
        occurredAt: $day2Time
    );

    // Entry should NOT be rejected by anti-passback because it is a new day and policy is AUTO_RESOLVE_NEXT_DAY_ENTRY
    expect($day2Result->success)->toBeTrue()
        ->and($day2Result->currentStatus)->toBe('INSIDE');

    // Day 1 event should now be marked as unclosed
    $day1Event = $day1Result->event->fresh();
    expect($day1Event->is_unclosed)->toBeTrue()
        ->and($day1Event->unclosed_resolved_at)->not->toBeNull();
});

test('daily reconciliation command executes cleanly and closes pending departures', function () {
    // Setup unclosed departure policy as AUTO_CLOSE_END_OF_SHIFT
    $this->institution->update([
        'unclosed_departure_policy' => UnclosedDeparturePolicy::AUTO_CLOSE_END_OF_SHIFT,
    ]);

    // Student enters on 2026-05-04 at 07:25
    $entryTime = Carbon::parse('2026-05-04 07:25:00', 'America/Lima')->setTimezone('UTC');
    $this->service->processScan(
        qrToken: $this->qrToken,
        eventType: AttendanceEventType::ENTRY,
        idempotencyKey: (string) Str::uuid(),
        gateId: $this->gate->id,
        operator: $this->operator,
        occurredAt: $entryTime
    );

    // Run reconciliation command for that date
    $this->artisan('attendance:close-pending-departures', ['--date' => '2026-05-04'])
        ->expectsOutputToContain('Conciliación completada')
        ->assertSuccessful();

    // An automated EXIT event should now exist for that student
    $exitEvent = AttendanceEvent::where('student_id', $this->student->id)
        ->where('event_type', AttendanceEventType::EXIT)
        ->first();

    expect($exitEvent)->not->toBeNull()
        ->and($exitEvent->source)->toBe('AUTO_CLOSE')
        ->and($exitEvent->notes)->toContain('Salida regularizada automáticamente');
});

test('updates institutional tolerance and departure policy via settings endpoint', function () {
    grantMembership($this->admin, $this->institution);

    $response = $this->actingAs($this->admin)->post(route('institutional.settings.update'), [
        'name' => 'Colegio San Agustín Modificado',
        'address' => 'Av. Javier Prado 456',
        'country' => 'Perú',
        'entry_tolerance_minutes' => 15,
        'early_exit_tolerance_minutes' => 20,
        'unclosed_departure_policy' => UnclosedDeparturePolicy::FLAG_OMITTED_FOR_INSPECTION->value,
    ]);

    $response->assertRedirect();
    $this->institution->refresh();

    expect($this->institution->entry_tolerance_minutes)->toBe(15)
        ->and($this->institution->early_exit_tolerance_minutes)->toBe(20)
        ->and($this->institution->unclosed_departure_policy)->toBe(UnclosedDeparturePolicy::FLAG_OMITTED_FOR_INSPECTION);
});
