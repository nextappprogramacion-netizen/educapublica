<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\QrIdentification\Actions\GenerateStudentQr;
use App\Modules\QrIdentification\Models\QrIssuanceBatch;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    $this->admin = User::factory()->create([
        'role' => 'admin',
        'permissions' => ['*'],
    ]);

    $this->operator = User::factory()->create([
        'role' => 'operator',
        'permissions' => ['qr.view', 'qr.generate', 'qr.generate_bulk', 'qr.print', 'qr.download', 'qr.revoke', 'qr.regenerate', 'qr.history'],
    ]);

    $this->unauthorizedUser = User::factory()->create([
        'role' => 'guest',
        'permissions' => [],
    ]);

    $this->level = EducationalLevel::firstOrCreate(
        ['code' => 'PRI'],
        ['name' => 'Primaria', 'is_active' => true]
    );

    $this->year = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_active' => true]
    );

    $this->classroom = Classroom::firstOrCreate(
        [
            'educational_level_id' => $this->level->id,
            'grade' => '4.º grado',
            'section' => 'A',
        ],
        ['is_active' => true]
    );

    $this->student = Student::create([
        'code' => 'ALU-2026-0045',
        'first_name' => 'Jose',
        'last_name' => 'Maria Arguedas',
        'document_type' => 'DNI',
        'document_number' => '40918273',
        'status' => StudentStatus::Active,
    ]);

    StudentEnrollment::create([
        'student_id' => $this->student->id,
        'classroom_id' => $this->classroom->id,
        'school_year_id' => $this->year->id,
        'status' => EnrollmentStatus::Active,
        'enrolled_at' => now(),
    ]);
});

test('unauthenticated users cannot access QR routes', function () {
    $this->get(route('qr.index'))->assertRedirect(route('login'));
    $this->get(route('qr.show', $this->student))->assertRedirect(route('login'));
    $this->post(route('qr.generate', $this->student))->assertRedirect(route('login'));
});

test('unauthorized users without qr permissions receive 403 Forbidden', function () {
    $this->actingAs($this->unauthorizedUser);

    $this->get(route('qr.index'))->assertForbidden();
    $this->get(route('qr.show', $this->student))->assertForbidden();
    $this->post(route('qr.generate', $this->student))->assertForbidden();
    $this->get(route('qr.bulk.create'))->assertForbidden();
    $this->get(route('qr.history'))->assertForbidden();
});

test('authorized user can view QR management index with statistics', function () {
    $this->actingAs($this->operator);

    $response = $this->get(route('qr.index'));

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('qr/Index')
            ->has('students')
            ->has('metrics')
            ->has('formData')
        );
});

test('can generate QR identification for a student', function () {
    $this->actingAs($this->operator);

    $response = $this->post(route('qr.generate', $this->student));

    $response->assertRedirect()
        ->assertSessionHas('success')
        ->assertSessionHas('issued_qr');

    $this->assertDatabaseHas('student_qr_codes', [
        'student_id' => $this->student->id,
        'status' => 'ACTIVE',
        'created_by' => $this->operator->id,
    ]);
});

test('can view student QR show page with card preview data', function () {
    $this->actingAs($this->operator);

    // Issue QR first
    app(GenerateStudentQr::class)->execute($this->student, $this->operator);

    $response = $this->get(route('qr.show', $this->student));

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('qr/Show')
            ->has('student')
            ->has('card')
        );
});

test('can revoke active QR code requiring a reason', function () {
    $this->actingAs($this->operator);

    app(GenerateStudentQr::class)->execute($this->student, $this->operator);

    // Attempt without reason must fail validation
    $badResponse = $this->post(route('qr.revoke', $this->student), ['reason' => '']);
    $badResponse->assertSessionHasErrors('reason');

    // With valid reason
    $response = $this->post(route('qr.revoke', $this->student), [
        'reason' => 'Carnet perdido por el titular',
    ]);

    $response->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('student_qr_codes', [
        'student_id' => $this->student->id,
        'status' => 'REVOKED',
        'revoked_by' => $this->operator->id,
        'revocation_reason' => 'Carnet perdido por el titular',
    ]);
});

test('can regenerate QR code with reason', function () {
    $this->actingAs($this->operator);

    app(GenerateStudentQr::class)->execute($this->student, $this->operator);

    $response = $this->post(route('qr.regenerate', $this->student), [
        'reason' => 'Desgaste severo del plástico',
    ]);

    $response->assertRedirect()
        ->assertSessionHas('success')
        ->assertSessionHas('issued_qr');

    // Should have 1 REVOKED and 1 ACTIVE
    expect($this->student->qrCodes()->where('status', 'REVOKED')->count())->toBe(1);
    expect($this->student->qrCodes()->where('status', 'ACTIVE')->count())->toBe(1);
});

test('can view and download card PDF', function () {
    $this->actingAs($this->operator);

    app(GenerateStudentQr::class)->execute($this->student, $this->operator);

    // View card screen
    $cardView = $this->get(route('qr.card', $this->student));
    $cardView->assertOk()
        ->assertInertia(fn ($page) => $page->component('qr/PrintPreview'));

    // Download PDF
    $pdfResponse = $this->get(route('qr.card.pdf', $this->student));
    $pdfResponse->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('can query candidates for bulk issuance wizard', function () {
    $this->actingAs($this->operator);

    $response = $this->get(route('qr.bulk.candidates', [
        'classroom_id' => $this->classroom->id,
    ]));

    $response->assertOk()
        ->assertJsonStructure([
            'total_selected',
            'without_qr_count',
            'with_active_qr_count',
            'eligible_students',
        ]);
});

test('can process bulk issuance and create batch record', function () {
    $this->actingAs($this->operator);

    // Create a second student
    $student2 = Student::create([
        'code' => 'ALU-2026-0046',
        'first_name' => 'Clorinda',
        'last_name' => 'Matto de Turner',
        'document_type' => 'DNI',
        'document_number' => '40918274',
        'status' => StudentStatus::Active,
    ]);

    StudentEnrollment::create([
        'student_id' => $student2->id,
        'classroom_id' => $this->classroom->id,
        'school_year_id' => $this->year->id,
        'status' => EnrollmentStatus::Active,
        'enrolled_at' => now(),
    ]);

    $response = $this->post(route('qr.bulk.store'), [
        'student_ids' => [$this->student->id, $student2->id],
        'batch_name' => 'Lote de Prueba',
    ]);

    $response->assertRedirect();

    $batch = QrIssuanceBatch::where('name', 'Lote de Prueba')->first();
    expect($batch)->not->toBeNull()
        ->and($batch->successful_count)->toBe(2)
        ->and($batch->status->value)->toBe('COMPLETED');

    expect($this->student->fresh()->hasActiveQr())->toBeTrue();
    expect($student2->fresh()->hasActiveQr())->toBeTrue();
});

test('can export multiple active cards as a single PDF', function () {
    $this->actingAs($this->operator);

    app(GenerateStudentQr::class)->execute($this->student, $this->operator);

    $response = $this->get(route('qr.export.cards', [
        'student_ids' => [$this->student->id],
    ]));

    $response->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('can view global QR audit history', function () {
    $this->actingAs($this->operator);

    app(GenerateStudentQr::class)->execute($this->student, $this->operator);

    $response = $this->get(route('qr.history'));

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('qr/History')
            ->has('records')
        );
});

test('can filter QR index and bulk candidates by educational_level_id and school_year_id without SQL errors', function () {
    $this->actingAs($this->operator);

    $levelId = $this->student->currentEnrollment->classroom->educational_level_id;
    $yearId = $this->student->currentEnrollment->school_year_id;

    $this->get(route('qr.index', [
        'educational_level_id' => $levelId,
        'school_year_id' => $yearId,
    ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('qr/Index')
            ->where('students.total', 1)
        );

    $this->getJson(route('qr.bulk.candidates', [
        'educational_level_id' => $levelId,
        'school_year_id' => $yearId,
    ]))
        ->assertOk()
        ->assertJsonPath('total_selected', 1)
        ->assertJsonPath('without_qr_count', 1);
});

test('regenerate enforces qr.regenerate permission instead of qr.revoke', function () {
    app(GenerateStudentQr::class)->execute($this->student, $this->operator);

    $revokeOnlyUser = User::factory()->create([
        'role' => 'operator',
        'permissions' => ['qr.view', 'qr.revoke'],
    ]);

    $regenerateOnlyUser = User::factory()->create([
        'role' => 'operator',
        'permissions' => ['qr.view', 'qr.regenerate'],
    ]);

    $this->actingAs($revokeOnlyUser)
        ->post(route('qr.regenerate', $this->student), [
            'reason' => 'Intento sin permiso de regeneración',
        ])
        ->assertForbidden();

    $this->actingAs($regenerateOnlyUser)
        ->post(route('qr.regenerate', $this->student), [
            'reason' => 'Pérdida de carnet escolar',
        ])
        ->assertRedirect();
});

test('cannot generate, regenerate, or print card for inactive or withdrawn student', function () {
    $this->actingAs($this->operator);

    $inactiveStudent = Student::create([
        'code' => 'ALU-INACT-QR-01',
        'first_name' => 'Inactivo',
        'last_name' => 'Alumno',
        'status' => StudentStatus::Inactive,
    ]);

    $this->post(route('qr.generate', $inactiveStudent))
        ->assertSessionHasErrors(['student']);

    expect($inactiveStudent->fresh()->hasActiveQr())->toBeFalse();

    // Active student gets QR, then becomes inactive -> cannot regenerate or view/download card
    app(GenerateStudentQr::class)->execute($this->student, $this->operator);
    $this->student->update(['status' => StudentStatus::Withdrawn]);

    $this->post(route('qr.regenerate', $this->student), [
        'reason' => 'Reemisión no permitida',
    ])->assertSessionHasErrors(['student']);

    $this->get(route('qr.card', $this->student))
        ->assertRedirect(route('qr.show', $this->student))
        ->assertSessionHas('error');

    $this->get(route('qr.card.pdf', $this->student))
        ->assertRedirect(route('qr.show', $this->student))
        ->assertSessionHas('error');
});

test('bulk issue deduplicates student_ids and completes cleanly', function () {
    $this->actingAs($this->operator);

    $this->post(route('qr.bulk.store'), [
        'student_ids' => [$this->student->id, $this->student->id],
        'batch_name' => 'Lote Deduplicado',
    ])->assertRedirect();

    $batch = QrIssuanceBatch::where('name', 'Lote Deduplicado')->first();
    expect($batch)->not->toBeNull()
        ->and($batch->total_students)->toBe(1)
        ->and($batch->successful_count)->toBe(1)
        ->and($batch->failed_count)->toBe(0)
        ->and($batch->status->value)->toBe('COMPLETED');
});

test('exposes shifts in QR module and filters QR index and bulk candidates by school_shift_id', function () {
    $this->actingAs($this->operator);

    $morningShift = SchoolShift::firstOrCreate(
        ['code' => 'MAN-QR'],
        ['name' => 'Mañana', 'start_time' => '07:30', 'end_time' => '13:30', 'is_active' => true]
    );
    $afternoonShift = SchoolShift::firstOrCreate(
        ['code' => 'TAR-QR'],
        ['name' => 'Tarde', 'start_time' => '13:45', 'end_time' => '18:30', 'is_active' => true]
    );

    $this->classroom->update(['school_shift_id' => $morningShift->id]);

    $afternoonClassroom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'school_shift_id' => $afternoonShift->id,
        'grade' => '4.º GRADO',
        'section' => 'C',
        'is_active' => true,
    ]);

    $afternoonStudent = Student::create([
        'code' => 'ALU-2026-TAR-01',
        'first_name' => 'Ricardo',
        'last_name' => 'Palma',
        'status' => StudentStatus::Active,
    ]);

    StudentEnrollment::create([
        'student_id' => $afternoonStudent->id,
        'classroom_id' => $afternoonClassroom->id,
        'school_year_id' => $this->year->id,
        'status' => EnrollmentStatus::Active,
        'enrolled_at' => now(),
    ]);

    $this->get(route('qr.index', ['school_shift_id' => $morningShift->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('qr/Index')
            ->has('formData.shifts')
            ->where('students.total', 1)
            ->where('students.data.0.id', $this->student->id)
            ->where('students.data.0.current_enrollment.classroom.shift.name', 'MAÑANA')
        );

    $this->getJson(route('qr.bulk.candidates', ['school_shift_id' => $afternoonShift->id]))
        ->assertOk()
        ->assertJsonPath('total_selected', 1)
        ->assertJsonPath('eligible_students.0.id', $afternoonStudent->id)
        ->assertJsonPath('eligible_students.0.shift_name', 'TARDE');
});
