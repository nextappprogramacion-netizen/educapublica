<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Enums\SchoolYearStatus;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->institution = Institution::create([
        'name' => 'I.E. Matrículas Prueba',
        'address' => 'Av. Principal 100',
        'country' => 'Perú',
        'is_active' => true,
    ]);

    $this->admin = User::factory()->create([
        'role' => 'admin',
        'permissions' => ['*'],
    ]);
    grantMembership($this->admin, $this->institution, 'assistant');
    DB::table('institution_user')
        ->where('user_id', $this->admin->id)
        ->where('institution_id', $this->institution->id)
        ->update(['permissions' => json_encode(['institutional.enrollments.create'])]);

    $this->level = EducationalLevel::firstOrCreate(
        ['institution_id' => $this->institution->id, 'code' => 'SEC-ENR'],
        ['name' => 'Secundaria', 'is_active' => true]
    );
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();

    $this->shift = SchoolShift::firstOrCreate(
        ['institution_id' => $this->institution->id, 'code' => 'MAN-ENR'],
        ['name' => 'Mañana', 'start_time' => '07:30:00', 'end_time' => '13:30:00', 'is_active' => true]
    );
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    $this->year = SchoolYear::firstOrCreate(
        ['institution_id' => $this->institution->id, 'name' => '2026'],
        [
            'starts_at' => '2026-03-01',
            'ends_at' => '2026-12-20',
            'status' => SchoolYearStatus::ACTIVE,
            'is_current' => true,
            'is_active' => true,
        ]
    );
    $this->year->forceFill(['institution_id' => $this->institution->id])->save();

    $this->classroom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'school_shift_id' => $this->shift->id,
        'grade' => '1.º GRADO',
        'section' => 'A',
        'capacity' => 2,
        'is_active' => true,
    ]);
    $this->classroom->forceFill(['institution_id' => $this->institution->id])->save();
});

test('can view the institutional enrollment create page with live data', function () {
    $this->actingAs($this->admin)
        ->get(route('institutional.enrollments.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('institutional/enrollments/Create')
            ->has('levels')
            ->has('classrooms')
            ->has('enrollmentsByYearClassroom')
            ->has('schoolYears')
            ->has('existingStudents')
            ->has('suggestedSolicitudeCode')
        );
});

test('unauthorized user cannot view or submit enrollment create', function () {
    $viewer = User::factory()->create([
        'role' => 'viewer',
        'permissions' => ['institution.view'],
    ]);
    grantMembership($viewer, $this->institution, 'assistant');
    DB::table('institution_user')
        ->where('user_id', $viewer->id)
        ->where('institution_id', $this->institution->id)
        ->update(['permissions' => json_encode(['institutional.enrollments.view'])]);

    $this->actingAs($viewer)
        ->get(route('institutional.enrollments.create'))
        ->assertForbidden();

    $this->actingAs($viewer)
        ->post(route('institutional.enrollments.store'), [
            'first_name' => 'No',
            'last_name' => 'Autorizado',
            'classroom_id' => $this->classroom->id,
            'school_year_id' => $this->year->id,
        ])
        ->assertForbidden();
});

test('can create and enroll a new student via institutional enrollments store', function () {
    $this->actingAs($this->admin)
        ->post(route('institutional.enrollments.store'), [
            'first_name' => 'Sofía Valentina',
            'last_name' => 'Huamán Benavides',
            'document_type' => 'DNI',
            'document_number' => '72849103',
            'birth_date' => '2013-03-12',
            'gender' => 'FEMALE',
            'address' => 'Av. Los Fresnos 340',
            'phone' => '984123456',
            'guardian_name' => 'Carmen Elena Benavides Prado',
            'guardian_relationship' => 'MADRE',
            'guardian_phone' => '984123456',
            'guardian_document_number' => '42981055',
            'guardian_email' => 'carmen@example.com',
            'classroom_id' => $this->classroom->id,
            'school_year_id' => $this->year->id,
            'enrolled_at' => '2026-03-02',
        ])
        ->assertRedirect(route('institutional.enrollments.index'))
        ->assertSessionHas('success');

    $student = Student::where('document_number', '72849103')->first();
    expect($student)->not->toBeNull()
        ->and($student->first_name)->toBe('SOFÍA VALENTINA')
        ->and($student->last_name)->toBe('HUAMÁN BENAVIDES')
        ->and($student->guardian_name)->toBe('CARMEN ELENA BENAVIDES PRADO');

    $enrollment = StudentEnrollment::where('student_id', $student->id)
        ->where('school_year_id', $this->year->id)
        ->first();
    expect($enrollment)->not->toBeNull()
        ->and($enrollment->classroom_id)->toBe($this->classroom->id)
        ->and($enrollment->status)->toBe(EnrollmentStatus::Active);
});

test('can enroll an existing student for continuity and update guardian contact', function () {
    $existing = Student::create([
        'code' => 'ALU-2026-88001',
        'document_type' => 'DNI',
        'document_number' => '76192841',
        'first_name' => 'Diego',
        'last_name' => 'Quispe Mamani',
        'status' => StudentStatus::Active,
    ]);
    $existing->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->admin)
        ->post(route('institutional.enrollments.store'), [
            'student_id' => $existing->id,
            'classroom_id' => $this->classroom->id,
            'school_year_id' => $this->year->id,
            'enrolled_at' => '2026-03-03',
            'guardian_name' => 'Juan Quispe',
            'guardian_relationship' => 'PADRE',
            'guardian_phone' => '984111222',
        ])
        ->assertRedirect(route('institutional.enrollments.index'))
        ->assertSessionHas('success');

    expect($existing->fresh()->guardian_name)->toBe('JUAN QUISPE')
        ->and($existing->fresh()->guardian_phone)->toBe('984111222');

    expect(StudentEnrollment::where('student_id', $existing->id)
        ->where('classroom_id', $this->classroom->id)
        ->where('school_year_id', $this->year->id)
        ->where('status', EnrollmentStatus::Active->value)
        ->exists())->toBeTrue();
});

test('enforces classroom capacity and unique DNI on institutional enrollment store', function () {
    $this->classroom->update(['capacity' => 1]);

    $this->actingAs($this->admin)
        ->post(route('institutional.enrollments.store'), [
            'first_name' => 'Primero',
            'last_name' => 'Uno',
            'document_type' => 'DNI',
            'document_number' => '71112222',
            'classroom_id' => $this->classroom->id,
            'school_year_id' => $this->year->id,
        ])
        ->assertRedirect(route('institutional.enrollments.index'));

    // Duplicate DNI rejected
    $this->actingAs($this->admin)
        ->post(route('institutional.enrollments.store'), [
            'first_name' => 'Duplicado',
            'last_name' => 'Dos',
            'document_type' => 'DNI',
            'document_number' => '71112222',
            'classroom_id' => $this->classroom->id,
            'school_year_id' => $this->year->id,
        ])
        ->assertSessionHasErrors(['document_number']);

    // Capacity exceeded rejected
    $this->actingAs($this->admin)
        ->post(route('institutional.enrollments.store'), [
            'first_name' => 'Segundo',
            'last_name' => 'Dos',
            'document_type' => 'DNI',
            'document_number' => '73334444',
            'classroom_id' => $this->classroom->id,
            'school_year_id' => $this->year->id,
        ])
        ->assertSessionHasErrors(['classroom_id']);
});
