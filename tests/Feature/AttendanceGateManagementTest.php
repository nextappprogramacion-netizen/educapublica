<?php

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceGate;
use App\Modules\QrIdentification\Actions\GenerateStudentQr;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
        'permissions' => ['*'],
    ]);

    $this->gateManager = User::factory()->create([
        'role' => 'operator',
        'permissions' => ['attendance.manage_gates'],
    ]);

    $this->unauthorizedUser = User::factory()->create([
        'role' => 'operator',
        'permissions' => ['attendance.scan'],
    ]);
});

test('authorized user can view gates index and filter results', function () {
    AttendanceGate::create([
        'name' => 'Puerta Norte',
        'code' => 'GATE-N1',
        'location' => 'Av. Norte 100',
        'is_active' => true,
    ]);

    AttendanceGate::create([
        'name' => 'Puerta Sur',
        'code' => 'GATE-S1',
        'location' => 'Calle Sur 200',
        'is_active' => false,
    ]);

    $response = $this->actingAs($this->gateManager)->get(route('attendance.gates.index', [
        'status' => 'active',
        'search' => 'Norte',
    ]));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('attendance/Gates')
        ->has('gates', 1)
        ->where('gates.0.code', 'GATE-N1')
        ->where('metrics.active', 1)
        ->where('metrics.inactive', 1)
    );
});

test('unauthorized user cannot access gates management endpoints', function () {
    $gate = AttendanceGate::create([
        'name' => 'Puerta Principal',
        'code' => 'GATE-AUTH',
        'is_active' => true,
    ]);

    $this->actingAs($this->unauthorizedUser)->get(route('attendance.gates.index'))->assertForbidden();
    $this->actingAs($this->unauthorizedUser)->post(route('attendance.gates.store'), [
        'name' => 'Nueva',
        'code' => 'GATE-NEW',
    ])->assertForbidden();
    $this->actingAs($this->unauthorizedUser)->patch(route('attendance.gates.toggle', $gate))->assertForbidden();
    $this->actingAs($this->unauthorizedUser)->delete(route('attendance.gates.destroy', $gate))->assertForbidden();
});

test('admin can create, update, toggle, and delete an unused attendance gate', function () {
    // Create with lowercase code -> normalized to uppercase
    $this->actingAs($this->admin)->post(route('attendance.gates.store'), [
        'name' => 'Puerta Secundaria',
        'code' => ' gate-sec ',
        'location' => 'Patio Este',
        'is_active' => true,
    ])->assertRedirect();

    $gate = AttendanceGate::where('code', 'GATE-SEC')->firstOrFail();
    expect($gate->name)->toBe('Puerta Secundaria')
        ->and($gate->is_active)->toBeTrue();

    // Duplicate code rejected
    $this->actingAs($this->admin)->post(route('attendance.gates.store'), [
        'name' => 'Otra Puerta',
        'code' => 'gate-sec',
    ])->assertSessionHasErrors('code');

    // Update
    $this->actingAs($this->admin)->put(route('attendance.gates.update', $gate), [
        'name' => 'Puerta Secundaria Renovada',
        'code' => 'GATE-SEC',
        'location' => 'Patio Oeste',
        'is_active' => true,
    ])->assertRedirect();

    expect($gate->fresh()->name)->toBe('Puerta Secundaria Renovada')
        ->and($gate->fresh()->location)->toBe('Patio Oeste');

    // Toggle active state
    $this->actingAs($this->admin)->patch(route('attendance.gates.toggle', $gate))
        ->assertRedirect();

    expect($gate->fresh()->is_active)->toBeFalse();

    // Delete unused gate
    $this->actingAs($this->admin)->delete(route('attendance.gates.destroy', $gate))
        ->assertRedirect();

    expect(AttendanceGate::find($gate->id))->toBeNull();
});

test('prevents deleting a gate that already has attendance events', function () {
    $gate = AttendanceGate::create([
        'name' => 'Puerta Con Historial',
        'code' => 'GATE-USED',
        'is_active' => true,
    ]);

    $student = Student::create([
        'code' => 'ALU-GATE-01',
        'first_name' => 'Lucia',
        'last_name' => 'Mendez',
        'document_type' => 'DNI',
        'document_number' => '87654321',
        'status' => StudentStatus::Active,
    ]);

    $qr = app(GenerateStudentQr::class)->execute($student, $this->admin)['qrCode'];

    AttendanceEvent::create([
        'student_id' => $student->id,
        'student_qr_code_id' => $qr->id,
        'attendance_gate_id' => $gate->id,
        'operator_id' => $this->admin->id,
        'event_type' => 'ENTRY',
        'occurred_at' => now('UTC'),
        'idempotency_key' => (string) Str::uuid(),
        'source' => 'SCANNER',
    ]);

    $response = $this->actingAs($this->admin)->delete(route('attendance.gates.destroy', $gate));

    $response->assertSessionHasErrors('error');
    expect(AttendanceGate::find($gate->id))->not->toBeNull();
});
