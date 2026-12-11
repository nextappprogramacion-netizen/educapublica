<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentStatusLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->institution = Institution::firstOrCreate(
        ['name' => 'I.E. Gestión Estudiantil'],
        ['address' => 'Av. Principal 100', 'country' => 'Perú', 'is_active' => true]
    );

    $this->admin = User::factory()->create([
        'role' => 'admin',
        'permissions' => ['*'],
    ]);
    grantMembership($this->admin, $this->institution);

    $this->level = EducationalLevel::firstOrCreate(
        ['institution_id' => $this->institution->id, 'code' => 'PRI'],
        ['name' => 'Primaria', 'is_active' => true]
    );
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();

    $this->year = SchoolYear::firstOrCreate(
        ['institution_id' => $this->institution->id, 'name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_active' => true]
    );
    $this->year->forceFill(['institution_id' => $this->institution->id])->save();

    $this->classroom = Classroom::firstOrCreate(
        [
            'institution_id' => $this->institution->id,
            'educational_level_id' => $this->level->id,
            'grade' => '1.º grado',
            'section' => 'A',
        ],
        ['is_active' => true]
    );
    $this->classroom->forceFill(['institution_id' => $this->institution->id])->save();
});

test('can create a student with auto-generated code and initial enrollment', function () {
    $this->actingAs($this->admin);

    $response = $this->post(route('students.store'), [
        'first_name' => 'Mario',
        'last_name' => 'Vargas Llosa',
        'document_type' => 'DNI',
        'document_number' => '10293847',
        'birth_date' => '2015-03-28',
        'gender' => 'MALE',
        'classroom_id' => $this->classroom->id,
        'school_year_id' => $this->year->id,
    ]);

    $response->assertSessionHasNoErrors();

    $student = Student::where('document_number', '10293847')->first();
    expect($student)->not->toBeNull()
        ->and($student->first_name)->toBe('MARIO')
        ->and($student->last_name)->toBe('VARGAS LLOSA')
        ->and($student->code)->toStartWith('ALU-')
        ->and($student->status)->toBe(StudentStatus::Active);

    // Initial enrollment created
    expect($student->currentEnrollment)->not->toBeNull()
        ->and($student->currentEnrollment->classroom_id)->toBe($this->classroom->id)
        ->and($student->currentEnrollment->school_year_id)->toBe($this->year->id);
});

test('can create and update a student with guardian information', function () {
    $this->actingAs($this->admin);

    $response = $this->post(route('students.store'), [
        'first_name' => 'Diego',
        'last_name' => 'Morales',
        'document_type' => 'DNI',
        'document_number' => '72839102',
        'guardian_name' => 'Roberto Morales Torres',
        'guardian_relationship' => 'Padre',
        'guardian_phone' => '987654321',
        'guardian_document_number' => '09876543',
        'guardian_email' => 'roberto.morales@example.com',
    ]);

    $response->assertSessionHasNoErrors();

    $student = Student::where('document_number', '72839102')->first();
    expect($student)->not->toBeNull()
        ->and($student->guardian_name)->toBe('ROBERTO MORALES TORRES')
        ->and($student->guardian_relationship)->toBe('PADRE')
        ->and($student->guardian_phone)->toBe('987654321')
        ->and($student->guardian_document_number)->toBe('09876543')
        ->and($student->guardian_email)->toBe('roberto.morales@example.com');

    // Update guardian info
    $updateResponse = $this->put(route('students.update', $student), [
        'first_name' => 'Diego',
        'last_name' => 'Morales',
        'guardian_name' => 'Carmen Torres Vega',
        'guardian_relationship' => 'Madre',
        'guardian_phone' => '912345678',
    ]);

    $updateResponse->assertSessionHasNoErrors();

    $student->refresh();
    expect($student->guardian_name)->toBe('CARMEN TORRES VEGA')
        ->and($student->guardian_relationship)->toBe('MADRE')
        ->and($student->guardian_phone)->toBe('912345678');
});

test('student and guardian email are stored and saved in lowercase', function () {
    $this->actingAs($this->admin);

    $response = $this->post(route('students.store'), [
        'code' => 'EST-TEST-EMAIL',
        'document_type' => 'DNI',
        'document_number' => '88990011',
        'first_name' => 'Luis',
        'last_name' => 'Paredes',
        'email' => 'LUIS.PAREDES@EXAMPLE.COM',
        'guardian_email' => 'PADRE.LUIS@EXAMPLE.COM',
    ]);

    $response->assertSessionHasNoErrors();

    $student = Student::where('code', 'EST-TEST-EMAIL')->first();
    expect($student)->not->toBeNull()
        ->and($student->email)->toBe('luis.paredes@example.com')
        ->and($student->guardian_email)->toBe('padre.luis@example.com');
});

test('prevents duplicate student code', function () {
    $this->actingAs($this->admin);

    $existing = Student::create([
        'code' => 'ALU-UNIQUE-01',
        'first_name' => 'Ana',
        'last_name' => 'García',
        'status' => StudentStatus::Active,
    ]);
    $existing->forceFill(['institution_id' => $this->institution->id])->save();

    $response = $this->post(route('students.store'), [
        'code' => 'ALU-UNIQUE-01',
        'first_name' => 'Beatriz',
        'last_name' => 'Pérez',
    ]);

    $response->assertSessionHasErrors(['code']);
});

test('prevents duplicate document number', function () {
    $this->actingAs($this->admin);

    $existing = Student::create([
        'code' => 'ALU-DOC-01',
        'document_type' => 'DNI',
        'document_number' => '44556677',
        'first_name' => 'Carlos',
        'last_name' => 'López',
        'status' => StudentStatus::Active,
    ]);
    $existing->forceFill(['institution_id' => $this->institution->id])->save();

    $response = $this->post(route('students.store'), [
        'document_type' => 'DNI',
        'document_number' => '44556677',
        'first_name' => 'César',
        'last_name' => 'Vallejo',
    ]);

    $response->assertSessionHasErrors(['document_number']);
});

test('can upload student photo and reject invalid mime types', function () {
    Storage::fake('public');
    $this->actingAs($this->admin);

    // 1. Valid photo (JPG)
    $validPhoto = UploadedFile::fake()->image('avatar.jpg', 300, 300);

    $response = $this->post(route('students.store'), [
        'first_name' => 'Lucía',
        'last_name' => 'Méndez',
        'photo' => $validPhoto,
    ]);

    $response->assertSessionHasNoErrors();
    $student = Student::where('first_name', 'LUCÍA')->first();
    expect($student->photo_path)->not->toBeNull();
    Storage::disk('public')->assertExists($student->photo_path);

    // 2. Invalid file type (PDF)
    $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

    $responseInvalid = $this->post(route('students.store'), [
        'first_name' => 'Pedro',
        'last_name' => 'Suárez',
        'photo' => $invalidFile,
    ]);

    $responseInvalid->assertSessionHasErrors(['photo']);
});

test('can update student information and change photo', function () {
    Storage::fake('public');
    $this->actingAs($this->admin);

    $oldPhoto = UploadedFile::fake()->image('old.jpg');
    $oldPath = Storage::disk('public')->putFile('students', $oldPhoto);

    $student = Student::create([
        'code' => 'ALU-UPDATE-01',
        'first_name' => 'Original',
        'last_name' => 'Name',
        'photo_path' => $oldPath,
        'phone' => '123456789',
        'status' => StudentStatus::Active,
    ]);
    $student->forceFill(['institution_id' => $this->institution->id])->save();

    $newPhoto = UploadedFile::fake()->image('new.png');

    $response = $this->put(route('students.update', $student), [
        'first_name' => 'Updated',
        'last_name' => 'Name',
        'phone' => '999888777',
        'photo' => $newPhoto,
    ]);

    $response->assertSessionHasNoErrors();

    $student->refresh();
    expect($student->first_name)->toBe('UPDATED')
        ->and($student->phone)->toBe('999888777')
        ->and($student->photo_path)->not->toBe($oldPath);

    // Previous photo was deleted
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($student->photo_path);
});

test('can change student status and creates auditable log', function () {
    $this->actingAs($this->admin);

    $student = Student::create([
        'code' => 'ALU-STATUS-01',
        'first_name' => 'Fernando',
        'last_name' => 'Tatis',
        'status' => StudentStatus::Active,
    ]);
    $student->forceFill(['institution_id' => $this->institution->id])->save();

    $response = $this->patch(route('students.status.update', $student), [
        'status' => 'INACTIVE',
        'reason' => 'Licencia médica temporal de 30 días',
    ]);

    $response->assertSessionHasNoErrors();

    $student->refresh();
    expect($student->status)->toBe(StudentStatus::Inactive);

    // Verify audit log
    $log = StudentStatusLog::where('student_id', $student->id)->latest()->first();
    expect($log)->not->toBeNull()
        ->and($log->previous_status)->toBe('ACTIVE')
        ->and($log->new_status)->toBe('INACTIVE')
        ->and($log->reason)->toBe('LICENCIA MÉDICA TEMPORAL DE 30 DÍAS')
        ->and($log->changed_by)->toBe($this->admin->id);
});

test('enforces user permissions for students actions', function () {
    $restrictedUser = User::factory()->create([
        'role' => 'viewer',
        'permissions' => ['students.view'], // cannot create or change status
    ]);

    $school = Institution::create(['name' => 'COLEGIO', 'address' => 'DIR', 'country' => 'PERU', 'is_active' => true]);
    grantMembership($restrictedUser, $school, 'assistant');
    $this->actingAs($restrictedUser);

    // Can view list on primary route and legacy route redirects
    $this->get(route('institutional.students.index'))->assertOk();
    $this->get(route('students.index'))->assertRedirect(route('institutional.students.index'));

    // Cannot create student (403)
    $this->post(route('students.store'), [
        'first_name' => 'Intento',
        'last_name' => 'Fallido',
    ])->assertForbidden();
});

test('enforces authorization on student enrollment endpoint for unauthorized, pending, and authorized users', function () {
    $student = Student::create([
        'code' => 'ALU-AUTH-ENR-01',
        'first_name' => 'Camila',
        'last_name' => 'Rojas',
        'status' => StudentStatus::Active,
    ]);
    $student->forceFill(['institution_id' => $this->institution->id])->save();

    $payload = [
        'classroom_id' => $this->classroom->id,
        'school_year_id' => $this->year->id,
    ];

    // 1. User without students.update permission receives 403
    $viewerUser = User::factory()->create([
        'role' => 'viewer',
        'permissions' => ['students.view'],
    ]);
    grantMembership($viewerUser, $this->institution, 'assistant');

    $this->actingAs($viewerUser)
        ->post(route('students.enrollments.store', $student), $payload)
        ->assertForbidden();

    // 2. Pending user (even if permissions array contains wildcard/update) receives 403
    $pendingUser = User::factory()->create([
        'role' => 'pending',
        'permissions' => ['*'],
    ]);
    DB::table('institution_user')->insert([
        'institution_id' => $this->institution->id,
        'user_id' => $pendingUser->id,
        'role' => 'pending',
        'permissions' => json_encode(['*', 'students.update']),
        'is_active' => true,
        'is_default' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($pendingUser)
        ->post(route('students.enrollments.store', $student), $payload)
        ->assertForbidden();

    expect(StudentEnrollment::where('student_id', $student->id)->count())->toBe(0);

    // 3. Non-admin operator with students.update permission can enroll
    $authorizedOperator = User::factory()->create([
        'role' => 'operator',
        'permissions' => ['students.update'],
    ]);
    grantMembership($authorizedOperator, $this->institution, 'assistant');
    DB::table('institution_user')
        ->where('institution_id', $this->institution->id)
        ->where('user_id', $authorizedOperator->id)
        ->update(['permissions' => json_encode(['students.update'])]);

    $this->actingAs($authorizedOperator)
        ->post(route('students.enrollments.store', $student), $payload)
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(StudentEnrollment::where('student_id', $student->id)
        ->where('classroom_id', $this->classroom->id)
        ->where('school_year_id', $this->year->id)
        ->where('status', EnrollmentStatus::Active)
        ->exists())->toBeTrue();

    // 4. Admin user can also enroll/transfer
    $secondClassroom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'grade' => '1.º grado',
        'section' => 'B',
        'is_active' => true,
    ]);
    $secondClassroom->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->admin)
        ->post(route('students.enrollments.store', $student), [
            'classroom_id' => $secondClassroom->id,
            'school_year_id' => $this->year->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(StudentEnrollment::where('student_id', $student->id)
        ->where('classroom_id', $secondClassroom->id)
        ->where('status', EnrollmentStatus::Active)
        ->exists())->toBeTrue();
});

test('enforces classroom capacity when assigning classroom to student', function () {
    $this->actingAs($this->admin);

    // Set classroom capacity to 1
    $this->classroom->update(['capacity' => 1]);

    $student1 = Student::create([
        'code' => 'ALU-CAP-01',
        'first_name' => 'Primero',
        'last_name' => 'Alumno',
        'status' => StudentStatus::Active,
    ]);
    $student1->forceFill(['institution_id' => $this->institution->id])->save();

    // First student enrollment succeeds
    $response1 = $this->post(route('students.enrollments.store', $student1), [
        'classroom_id' => $this->classroom->id,
        'school_year_id' => $this->year->id,
    ]);
    $response1->assertSessionHasNoErrors();

    // Second student enrollment to same classroom should fail due to capacity exceeded
    $student2 = Student::create([
        'code' => 'ALU-CAP-02',
        'first_name' => 'Segundo',
        'last_name' => 'Alumno',
        'status' => StudentStatus::Active,
    ]);
    $student2->forceFill(['institution_id' => $this->institution->id])->save();

    $response2 = $this->post(route('students.enrollments.store', $student2), [
        'classroom_id' => $this->classroom->id,
        'school_year_id' => $this->year->id,
    ]);
    $response2->assertSessionHasErrors(['classroom_id']);
});

test('loads classroom shift and filters students by school_shift_id', function () {
    $school = Institution::create(['name' => 'COLEGIO', 'address' => 'DIR', 'country' => 'PERU', 'is_active' => true]);
    grantMembership($this->admin, $school);
    foreach ([$this->level, $this->year, $this->classroom] as $model) {
        $model->forceFill(['institution_id' => $school->id])->save();
    }
    $this->actingAs($this->admin);

    $morningShift = SchoolShift::firstOrCreate(
        ['code' => 'MAN-STU'],
        ['name' => 'Mañana', 'start_time' => '07:30', 'end_time' => '13:30', 'is_active' => true]
    );
    $afternoonShift = SchoolShift::firstOrCreate(
        ['code' => 'TAR-STU'],
        ['name' => 'Tarde', 'start_time' => '13:45', 'end_time' => '18:30', 'is_active' => true]
    );

    $this->classroom->update(['school_shift_id' => $morningShift->id]);

    $afternoonClassroom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'school_shift_id' => $afternoonShift->id,
        'grade' => '1.º GRADO',
        'section' => 'C',
        'is_active' => true,
    ]);
    foreach ([$morningShift, $afternoonShift, $afternoonClassroom] as $model) {
        $model->forceFill(['institution_id' => $school->id])->save();
    }

    $this->post(route('students.store'), [
        'first_name' => 'Valeria',
        'last_name' => 'Mañana',
        'classroom_id' => $this->classroom->id,
        'school_year_id' => $this->year->id,
    ])->assertSessionHasNoErrors();

    $this->post(route('students.store'), [
        'first_name' => 'Joaquín',
        'last_name' => 'Tarde',
        'classroom_id' => $afternoonClassroom->id,
        'school_year_id' => $this->year->id,
    ])->assertSessionHasNoErrors();

    expect(Student::whereIn('first_name', ['VALERIA', 'JOAQUÍN'])->where('institution_id', $school->id)->count())->toBe(2)
        ->and(StudentEnrollment::whereIn('classroom_id', [$this->classroom->id, $afternoonClassroom->id])->where('institution_id', $school->id)->count())->toBe(2);

    $this->get(route('institutional.students.index', ['school_shift_id' => $morningShift->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('students/Index')
            ->has('formData.shifts')
            ->has('students.data', 1)
            ->where('students.data.0.last_name', 'MAÑANA')
            ->where('students.data.0.current_enrollment.classroom.shift.name', 'MAÑANA')
        );
});

test('supports full student CRUD and enrollment on primary institutional routes and legacy redirects', function () {
    $school = Institution::create(['name' => 'COLEGIO', 'address' => 'DIR', 'country' => 'PERU', 'is_active' => true]);
    grantMembership($this->admin, $school);
    foreach ([$this->level, $this->year, $this->classroom] as $model) {
        $model->forceFill(['institution_id' => $school->id])->save();
    }
    $this->actingAs($this->admin);

    $this->get(route('institutional.students.create'))->assertOk();
    $this->get(route('students.create'))->assertRedirect(route('institutional.students.create'));

    $this->post(route('institutional.students.store'), [
        'first_name' => 'Elena',
        'last_name' => 'Valdivia',
        'document_type' => 'DNI',
        'document_number' => '70112233',
    ])->assertSessionHasNoErrors();

    $student = Student::where('document_number', '70112233')->firstOrFail();

    expect((int) $student->institution_id)->toBe($school->id);
    $this->get(route('institutional.students.show', $student))->assertOk();
    $this->get(route('students.show', $student))->assertRedirect(route('institutional.students.show', $student));

    $this->get(route('institutional.students.edit', $student))->assertOk();
    $this->get(route('students.edit', $student))->assertRedirect(route('institutional.students.edit', $student));

    $this->put(route('institutional.students.update', $student), [
        'first_name' => 'Elena María',
        'last_name' => 'Valdivia',
    ])->assertRedirect(route('institutional.students.show', $student));

    expect($student->fresh()->first_name)->toBe('ELENA MARÍA');

    $this->patch(route('institutional.students.status.update', $student), [
        'status' => 'INACTIVE',
        'reason' => 'SOLICITUD DE LICENCIA',
    ])->assertSessionHas('success');

    expect($student->fresh()->status)->toBe(StudentStatus::Inactive)
        ->and((int) StudentStatusLog::where('student_id', $student->id)->latest('id')->value('institution_id'))->toBe($school->id);

    $this->post(route('institutional.students.enrollments.store', $student), [
        'classroom_id' => $this->classroom->id,
        'school_year_id' => $this->year->id,
    ])->assertSessionHas('success');

    expect(StudentEnrollment::where('student_id', $student->id)
        ->where('classroom_id', $this->classroom->id)
        ->where('institution_id', $school->id)
        ->exists())->toBeTrue();
});
