<?php

use App\Models\User;
use App\Modules\Attendance\Enums\AttendanceRejectReason;
use App\Modules\Attendance\Enums\StudentAttendanceState;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceEventAdjustment;
use App\Modules\Attendance\Models\AttendanceGate;
use App\Modules\Attendance\Services\AttendanceStateService;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\QrIdentification\Actions\GenerateStudentQr;
use App\Modules\QrIdentification\Enums\QrCodeStatus;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
        'permissions' => ['*'],
    ]);

    $this->operator = User::factory()->create([
        'role' => 'operator',
        'permissions' => [
            'attendance.scan',
            'attendance.register_entry',
            'attendance.register_exit',
            'attendance.history',
            'attendance.view',
            'attendance.void',
        ],
    ]);

    $this->unauthorizedUser = User::factory()->create([
        'role' => 'guest',
        'permissions' => [],
    ]);

    $this->gate = AttendanceGate::firstOrCreate(
        ['code' => 'GATE-TEST-01'],
        [
            'name' => 'Puerta Principal Pruebas',
            'location' => 'Acceso Norte',
            'is_active' => true,
        ]
    );

    $this->inactiveGate = AttendanceGate::firstOrCreate(
        ['code' => 'GATE-INACTIVE-01'],
        [
            'name' => 'Puerta Clausurada',
            'location' => 'Oeste',
            'is_active' => false,
        ]
    );

    $this->level = EducationalLevel::firstOrCreate(
        ['code' => 'SEC'],
        ['name' => 'Secundaria', 'is_active' => true]
    );

    $this->year = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_active' => true]
    );

    $this->classroom = Classroom::firstOrCreate(
        [
            'educational_level_id' => $this->level->id,
            'grade' => '3.º grado',
            'section' => 'B',
        ],
        ['is_active' => true]
    );

    $this->student = Student::create([
        'code' => 'ALU-ATT-001',
        'first_name' => 'Mario',
        'last_name' => 'Vargas Llosa',
        'document_type' => 'DNI',
        'document_number' => '12345678',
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
    $this->plainToken = $this->qrGeneration['plainToken'];
    $this->qrCode = $this->qrGeneration['qrCode'];
});

test('terminal view loads properly for authorized operator', function () {
    $response = $this->actingAs($this->operator)->get(route('attendance.scan'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('attendance/Scan')
        ->has('gates')
        ->has('metrics')
        ->has('recentEvents')
    );
});

test('unauthorized user cannot view terminal or scan', function () {
    $response = $this->actingAs($this->unauthorizedUser)->get(route('attendance.scan'));
    $response->assertForbidden();

    $postResponse = $this->actingAs($this->unauthorizedUser)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
    ]);
    $postResponse->assertForbidden();
});

test('registers ENTRY successfully when student is outside', function () {
    $idempotencyKey = (string) Str::uuid();

    $response = $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
        'idempotency_key' => $idempotencyKey,
    ]);

    $response->assertOk();
    $response->assertJson([
        'success' => true,
        'status' => 'SUCCESS',
        'current_status' => 'INSIDE',
        'is_duplicate' => false,
    ]);

    $this->assertDatabaseHas('attendance_events', [
        'student_id' => $this->student->id,
        'attendance_gate_id' => $this->gate->id,
        'event_type' => 'ENTRY',
        'idempotency_key' => $idempotencyKey,
    ]);

    $stateService = app(AttendanceStateService::class);
    expect($stateService->getCurrentStatus($this->student->id))->toBe(StudentAttendanceState::INSIDE);
});

test('rejects consecutive ENTRY when student is already inside', function () {
    // 1. First entry
    $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ])->assertOk();

    // 2. Second entry attempt
    $response = $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ]);

    $response->assertStatus(422);
    $response->assertJson([
        'success' => false,
        'status' => 'REJECTED',
        'reject_reason' => AttendanceRejectReason::STUDENT_ALREADY_INSIDE->value,
    ]);

    expect(AttendanceEvent::where('student_id', $this->student->id)->count())->toBe(1);
});

test('registers EXIT successfully when student is inside', function () {
    // Entry
    $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ])->assertOk();

    // Exit
    $response = $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'EXIT',
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ]);

    $response->assertOk();
    $response->assertJson([
        'success' => true,
        'status' => 'SUCCESS',
        'current_status' => 'OUTSIDE',
    ]);

    $stateService = app(AttendanceStateService::class);
    expect($stateService->getCurrentStatus($this->student->id))->toBe(StudentAttendanceState::OUTSIDE);
    expect(AttendanceEvent::where('student_id', $this->student->id)->count())->toBe(2);
});

test('rejects EXIT when student is not inside', function () {
    $response = $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'EXIT',
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ]);

    $response->assertStatus(422);
    $response->assertJson([
        'success' => false,
        'status' => 'REJECTED',
        'reject_reason' => AttendanceRejectReason::STUDENT_NOT_INSIDE->value,
    ]);

    expect(AttendanceEvent::where('student_id', $this->student->id)->count())->toBe(0);
});

test('rejects scan when student is inactive', function () {
    $this->student->update(['status' => StudentStatus::Inactive]);

    $response = $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
    ]);

    $response->assertStatus(422);
    $response->assertJson([
        'success' => false,
        'status' => 'REJECTED',
        'reject_reason' => AttendanceRejectReason::STUDENT_INACTIVE->value,
    ]);
});

test('rejects scan when QR code is revoked', function () {
    $this->qrCode->update([
        'status' => QrCodeStatus::REVOKED->value,
        'revoked_at' => now(),
        'revoked_by' => $this->admin->id,
        'revocation_reason' => 'Carnet extraviado',
    ]);

    $response = $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
    ]);

    $response->assertStatus(422);
    $response->assertJson([
        'success' => false,
        'status' => 'REJECTED',
        'reject_reason' => AttendanceRejectReason::QR_REVOKED->value,
    ]);
});

test('rejects scan when QR code is expired', function () {
    $this->qrCode->update([
        'expires_at' => now()->subDay(),
    ]);

    $response = $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
    ]);

    $response->assertStatus(422);
    $response->assertJson([
        'success' => false,
        'status' => 'REJECTED',
        'reject_reason' => AttendanceRejectReason::QR_EXPIRED->value,
    ]);
});

test('rejects scan when gate is inactive', function () {
    $response = $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->inactiveGate->id,
    ]);

    $response->assertStatus(422);
    $response->assertJson([
        'success' => false,
        'status' => 'REJECTED',
        'reject_reason' => AttendanceRejectReason::GATE_INACTIVE->value,
    ]);
});

test('handles idempotency key safely and ignores duplicate requests', function () {
    $idempotencyKey = (string) Str::uuid();

    // 1st request
    $firstResponse = $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
        'idempotency_key' => $idempotencyKey,
    ]);
    $firstResponse->assertOk();
    $firstResponse->assertJson(['is_duplicate' => false]);

    // 2nd request with EXACT same idempotency key
    $secondResponse = $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
        'idempotency_key' => $idempotencyKey,
    ]);
    $secondResponse->assertOk();
    $secondResponse->assertJson([
        'success' => true,
        'is_duplicate' => true,
    ]);

    expect(AttendanceEvent::where('idempotency_key', $idempotencyKey)->count())->toBe(1);
});

test('allows administrative void of an attendance event and recalculates student status', function () {
    // 1. Register entry
    $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ])->assertOk();

    $event = AttendanceEvent::where('student_id', $this->student->id)->firstOrFail();
    $stateService = app(AttendanceStateService::class);
    expect($stateService->getCurrentStatus($this->student->id))->toBe(StudentAttendanceState::INSIDE);

    // 2. Void the entry
    $voidResponse = $this->actingAs($this->admin)->post(route('attendance.events.void', $event), [
        'reason' => 'Escaneo por error del carnet de otro estudiante',
    ]);
    $voidResponse->assertRedirect();

    $this->assertDatabaseHas('attendance_event_adjustments', [
        'attendance_event_id' => $event->id,
        'adjustment_type' => 'VOID',
        'created_by' => $this->admin->id,
    ]);

    // 3. Since the entry was voided, student's state is now OUTSIDE again!
    expect($stateService->getCurrentStatus($this->student->id))->toBe(StudentAttendanceState::OUTSIDE);

    // 4. An entry can now be registered again cleanly
    $newEntryResponse = $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ]);
    $newEntryResponse->assertOk();
});

test('prevents voiding an event twice', function () {
    $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ])->assertOk();

    $event = AttendanceEvent::where('student_id', $this->student->id)->firstOrFail();

    // First void
    $this->actingAs($this->admin)->post(route('attendance.events.void', $event), [
        'reason' => 'Motivo de anulación válido número 1',
    ])->assertRedirect();

    // Second void attempt should fail
    $secondResponse = $this->actingAs($this->admin)->post(route('attendance.events.void', $event), [
        'reason' => 'Intento repetido de anular el mismo movimiento',
    ]);
    $secondResponse->assertForbidden();

    expect(AttendanceEventAdjustment::where('attendance_event_id', $event->id)->count())->toBe(1);
});

test('history view lists and filters events correctly', function () {
    $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ])->assertOk();

    $response = $this->actingAs($this->operator)->get(route('attendance.history', [
        'event_type' => 'ENTRY',
        'search' => 'Mario',
    ]));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('attendance/History')
        ->has('events.data', 1)
        ->where('events.data.0.student.code', $this->student->code)
    );
});

test('is_voided returns true when adjustments relation is eager loaded', function () {
    $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ])->assertOk();

    $event = AttendanceEvent::where('student_id', $this->student->id)->firstOrFail();

    $this->actingAs($this->admin)->post(route('attendance.events.void', $event), [
        'reason' => 'Error de registro verificado',
    ])->assertRedirect();

    $reloadedWithAdjustments = AttendanceEvent::with('adjustments')->findOrFail($event->id);
    expect($reloadedWithAdjustments->is_voided)->toBeTrue();
});

test('previous day unclosed entry cannot be closed by today exit and is not counted as inside today', function () {
    AttendanceEvent::create([
        'student_id' => $this->student->id,
        'student_qr_code_id' => $this->qrCode->id,
        'attendance_gate_id' => $this->gate->id,
        'operator_id' => $this->operator->id,
        'event_type' => 'ENTRY',
        'occurred_at' => now('America/Lima')->subDay()->setTime(8, 0)->setTimezone('UTC'),
        'idempotency_key' => (string) Str::uuid(),
        'source' => 'SCANNER',
    ]);

    $stateService = app(AttendanceStateService::class);
    expect($stateService->getCurrentStatus($this->student->id))->toBe(StudentAttendanceState::OUTSIDE);
    expect($stateService->getTodayMetrics()['total_inside'])->toBe(0);

    $exitResponse = $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'EXIT',
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ]);

    $exitResponse->assertStatus(422)
        ->assertJson([
            'success' => false,
            'reject_reason' => AttendanceRejectReason::STUDENT_NOT_INSIDE->value,
        ]);
});

test('admin without explicit permissions array can scan attendance', function () {
    $adminWithoutPerms = User::factory()->create([
        'role' => 'admin',
        'permissions' => [],
    ]);

    $response = $this->actingAs($adminWithoutPerms)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ]);

    $response->assertOk()->assertJson(['success' => true]);
});

test('rejects disallowed scan source values from client requests', function () {
    $response = $this->actingAs($this->operator)->postJson(route('attendance.scan.process'), [
        'qr_token' => $this->plainToken,
        'event_type' => 'ENTRY',
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
        'source' => 'AUTO_CLOSE',
    ]);

    $response->assertStatus(422)->assertJsonValidationErrors(['source']);
});

test('history view ignores malformed dates and exposes accurate canVoid flag', function () {
    $readOnlyViewer = User::factory()->create([
        'role' => 'viewer',
        'permissions' => ['attendance.history'],
    ]);

    $response = $this->actingAs($readOnlyViewer)->get(route('attendance.history', [
        'date_from' => 'not-a-date',
        'date_to' => 'invalid',
    ]));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('attendance/History')
        ->where('canVoid', false)
    );
});

test('close pending departures command is idempotent when run multiple times', function () {
    $yesterday = now('America/Lima')->subDay();

    $entry = AttendanceEvent::create([
        'student_id' => $this->student->id,
        'student_qr_code_id' => $this->qrCode->id,
        'attendance_gate_id' => $this->gate->id,
        'operator_id' => $this->operator->id,
        'event_type' => 'ENTRY',
        'occurred_at' => $yesterday->copy()->setTime(8, 5)->setTimezone('UTC'),
        'idempotency_key' => (string) Str::uuid(),
        'source' => 'SCANNER',
    ]);

    $this->artisan('attendance:close-pending-departures', ['--date' => $yesterday->toDateString()])
        ->assertSuccessful();

    $notesAfterFirstRun = $entry->fresh()->notes;

    $this->artisan('attendance:close-pending-departures', ['--date' => $yesterday->toDateString()])
        ->assertSuccessful();

    expect($entry->fresh()->is_unclosed)->toBeTrue();
    expect($entry->fresh()->notes)->toBe($notesAfterFirstRun);
});

test('reusing idempotency key with different payload returns 409 IDEMPOTENCY_CONFLICT', function () {
    $idempotencyKey = (string) Str::uuid();

    $this->actingAs($this->operator)->postJson(route('attendance.entry'), [
        'qr_token' => $this->plainToken,
        'gate_id' => $this->gate->id,
        'idempotency_key' => $idempotencyKey,
    ])->assertOk()->assertJson([
        'success' => true,
        'code' => 'SUCCESS_ENTRY',
    ]);

    // Reuse same key but with EXIT instead of ENTRY -> conflict!
    $conflictResponse = $this->actingAs($this->operator)->postJson(route('attendance.exit'), [
        'qr_token' => $this->plainToken,
        'gate_id' => $this->gate->id,
        'idempotency_key' => $idempotencyKey,
    ]);

    $conflictResponse->assertStatus(409)->assertJson([
        'success' => false,
        'code' => AttendanceRejectReason::IDEMPOTENCY_CONFLICT->value,
        'reject_reason' => AttendanceRejectReason::IDEMPOTENCY_CONFLICT->value,
    ]);
});

test('dedicated entry, exit, student status, detail, and audit endpoints work properly', function () {
    $this->actingAs($this->operator)->postJson(route('attendance.entry'), [
        'qr_token' => $this->plainToken,
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ])->assertOk()->assertJson(['code' => 'SUCCESS_ENTRY']);

    $this->actingAs($this->operator)
        ->getJson(route('attendance.students.status', $this->student))
        ->assertOk()
        ->assertJson([
            'student_id' => $this->student->id,
            'current_status' => StudentAttendanceState::INSIDE->value,
        ]);

    $this->actingAs($this->operator)->postJson(route('attendance.exit'), [
        'qr_token' => $this->plainToken,
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ])->assertOk()->assertJson(['code' => 'SUCCESS_EXIT']);

    $exitEvent = AttendanceEvent::where('student_id', $this->student->id)
        ->where('event_type', 'EXIT')
        ->firstOrFail();

    $this->actingAs($this->operator)
        ->getJson(route('attendance.history.show', $exitEvent))
        ->assertOk()
        ->assertJson(['id' => $exitEvent->id, 'event_type' => 'EXIT']);

    $this->actingAs($this->operator)
        ->getJson(route('attendance.events.audit', $exitEvent))
        ->assertOk()
        ->assertJson(['event_id' => $exitEvent->id, 'is_voided' => false]);
});

test('prevents voiding an entry when a dependent exit exists on the same day', function () {
    $this->actingAs($this->operator)->postJson(route('attendance.entry'), [
        'qr_token' => $this->plainToken,
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ])->assertOk();

    $this->actingAs($this->operator)->postJson(route('attendance.exit'), [
        'qr_token' => $this->plainToken,
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ])->assertOk();

    $entry = AttendanceEvent::where('student_id', $this->student->id)
        ->where('event_type', 'ENTRY')
        ->firstOrFail();

    // Trying to void ENTRY while EXIT is still valid should fail with sequence error
    $this->actingAs($this->admin)->post(route('attendance.events.void', $entry), [
        'reason' => 'Intento de anular ingreso con salida activa',
    ])->assertSessionHasErrors('error');

    expect($entry->fresh()->is_voided)->toBeFalse();
});

test('attendance events and adjustments enforce immutability at model level', function () {
    $this->actingAs($this->operator)->postJson(route('attendance.entry'), [
        'qr_token' => $this->plainToken,
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
    ])->assertOk();

    $event = AttendanceEvent::where('student_id', $this->student->id)->firstOrFail();

    expect(fn () => $event->update(['event_type' => 'EXIT']))
        ->toThrow(LogicException::class);

    expect(fn () => $event->delete())
        ->toThrow(LogicException::class);

    $this->actingAs($this->admin)->post(route('attendance.events.void', $event), [
        'reason' => 'Anulación para probar inmutabilidad de ajuste',
    ])->assertRedirect();

    $adjustment = AttendanceEventAdjustment::where('attendance_event_id', $event->id)->firstOrFail();

    expect(fn () => $adjustment->update(['reason' => 'Alterado']))
        ->toThrow(LogicException::class);

    expect(fn () => $adjustment->delete())
        ->toThrow(LogicException::class);
});

test('tablet camera scanner view loads with institution, gates, metrics and rejects unauthorized users', function () {
    $this->actingAs($this->unauthorizedUser)
        ->get(route('attendance.scanner'))
        ->assertForbidden();

    $response = $this->actingAs($this->operator)->get(route('attendance.scanner'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('attendance/Scanner')
        ->has('gates')
        ->has('metrics')
        ->has('recentEvents')
        ->has('institution.name')
        ->where('operatorName', $this->operator->name)
    );

    // Camera source is accepted on /attendance/entry and /attendance/exit
    $this->actingAs($this->operator)->postJson(route('attendance.entry'), [
        'qr_token' => $this->plainToken,
        'gate_id' => $this->gate->id,
        'idempotency_key' => (string) Str::uuid(),
        'source' => 'CAMERA',
    ])->assertOk()->assertJson([
        'success' => true,
        'code' => 'SUCCESS_ENTRY',
    ]);
});
