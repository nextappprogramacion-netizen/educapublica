<?php

use App\Models\User;
use App\Modules\AcademicStructure\Models\Classroom;
use App\Modules\AcademicStructure\Models\EducationalLevel;
use App\Modules\AcademicStructure\Models\SchoolYear;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
        'permissions' => ['*'],
    ]);
});

test('classrooms route is accessible via students/classrooms and redirects from academic/classrooms', function () {
    $this->actingAs($this->admin);

    $this->get('/students/classrooms')->assertOk();
    $this->get('/academic/classrooms')->assertRedirect('/students/classrooms');
});

test('levels route is accessible via students/levels and redirects from academic/levels', function () {
    $this->actingAs($this->admin);

    $this->get('/students/levels')->assertOk();
    $this->get('/academic/levels')->assertRedirect('/students/levels');
});

test('school-years route is accessible via students/school-years and redirects from academic/school-years', function () {
    $this->actingAs($this->admin);

    $this->get('/students/school-years')->assertOk();
    $this->get('/academic/school-years')->assertRedirect('/students/school-years');
});

test('can create and update educational levels', function () {
    $this->actingAs($this->admin);

    $response = $this->post(route('academic.levels.store'), [
        'name' => 'Bachillerato Internacional',
        'code' => 'IB',
        'description' => 'Programa de diploma IB',
        'is_active' => true,
    ]);

    $response->assertSessionHasNoErrors();
    $level = EducationalLevel::where('code', 'IB')->first();
    expect($level)->not->toBeNull()
        ->and($level->name)->toBe('Bachillerato Internacional');

    // Update level
    $this->put(route('academic.levels.update', $level), [
        'name' => 'Bachillerato Actualizado',
        'code' => 'IB',
        'is_active' => true,
    ])->assertSessionHasNoErrors();

    $level->refresh();
    expect($level->name)->toBe('Bachillerato Actualizado');
});

test('can create classrooms and rejects duplicate grade and section for the same level', function () {
    $this->actingAs($this->admin);

    $level = EducationalLevel::firstOrCreate(['code' => 'PRI'], ['name' => 'Primaria']);

    $response = $this->post(route('academic.classrooms.store'), [
        'educational_level_id' => $level->id,
        'grade' => '6.º grado',
        'section' => 'C',
        'description' => 'Aula 6-C',
    ]);

    $response->assertSessionHasNoErrors();
    expect(Classroom::where('educational_level_id', $level->id)->where('grade', '6.º GRADO')->where('section', 'C')->exists())->toBeTrue();

    // Duplicate attempt
    $duplicateResponse = $this->post(route('academic.classrooms.store'), [
        'educational_level_id' => $level->id,
        'grade' => '6.º grado',
        'section' => 'C',
    ]);

    $duplicateResponse->assertSessionHasErrors(['section']);
});

test('allows only one school year to be active at a time', function () {
    $this->actingAs($this->admin);

    $year2026 = SchoolYear::firstOrCreate(['name' => '2026'], [
        'starts_at' => '2026-03-01',
        'ends_at' => '2026-12-20',
        'is_active' => true,
    ]);

    // Create a new year set to active
    $this->post(route('academic.school-years.store'), [
        'name' => '2027',
        'starts_at' => '2027-03-01',
        'ends_at' => '2027-12-20',
        'is_active' => true,
    ])->assertSessionHasNoErrors();

    $year2026->refresh();
    $year2027 = SchoolYear::where('name', '2027')->first();

    expect($year2027->is_active)->toBeTrue()
        ->and($year2026->is_active)->toBeFalse();

    // Re-activate 2026
    $this->patch(route('academic.school-years.activate', $year2026))->assertSessionHasNoErrors();

    $year2026->refresh();
    $year2027->refresh();

    expect($year2026->is_active)->toBeTrue()
        ->and($year2027->is_active)->toBeFalse();
});

test('can assign student to classroom and transfers previous active enrollment for the same year', function () {
    $this->actingAs($this->admin);

    $level = EducationalLevel::firstOrCreate(['code' => 'PRI'], ['name' => 'Primaria']);
    $year = SchoolYear::firstOrCreate(['name' => '2026'], ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_active' => true]);

    $classA = Classroom::firstOrCreate(
        ['educational_level_id' => $level->id, 'grade' => '3.º grado', 'section' => 'A'],
        ['is_active' => true]
    );

    $classB = Classroom::firstOrCreate(
        ['educational_level_id' => $level->id, 'grade' => '3.º grado', 'section' => 'B'],
        ['is_active' => true]
    );

    $student = Student::create([
        'code' => 'ALU-ENROLL-01',
        'first_name' => 'Gabriela',
        'last_name' => 'Mistral',
        'status' => StudentStatus::Active,
    ]);

    // 1. Initial assignment to Class A
    $this->post(route('students.enrollments.store', $student), [
        'classroom_id' => $classA->id,
        'school_year_id' => $year->id,
        'enrolled_at' => '2026-03-01',
    ])->assertSessionHasNoErrors();

    $firstEnrollment = StudentEnrollment::where('student_id', $student->id)
        ->where('classroom_id', $classA->id)
        ->first();

    expect($firstEnrollment->status)->toBe(EnrollmentStatus::Active);

    // 2. Transfer assignment to Class B
    $this->post(route('students.enrollments.store', $student), [
        'classroom_id' => $classB->id,
        'school_year_id' => $year->id,
        'enrolled_at' => '2026-04-15',
    ])->assertSessionHasNoErrors();

    $firstEnrollment->refresh();
    $secondEnrollment = StudentEnrollment::where('student_id', $student->id)
        ->where('classroom_id', $classB->id)
        ->first();

    // Previous enrollment is marked TRANSFERRED with withdrawal date, new one is ACTIVE
    expect($firstEnrollment->status)->toBe(EnrollmentStatus::Transferred)
        ->and($firstEnrollment->withdrawn_at)->not->toBeNull()
        ->and($secondEnrollment->status)->toBe(EnrollmentStatus::Active)
        ->and($student->enrollments()->count())->toBe(2);
});
