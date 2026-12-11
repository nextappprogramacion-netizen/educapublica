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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function createEnrollmentTenantFixture(string $suffix, int $capacity = 10): array
{
    $school = Institution::create([
        'name' => "I.E. MATRICULAS {$suffix}",
        'trade_name' => "COLEGIO {$suffix}",
        'address' => "AV. {$suffix} 100",
        'country' => 'PERU',
        'is_active' => true,
    ]);

    $level = EducationalLevel::create([
        'name' => "NIVEL {$suffix}",
        'code' => "NIV-{$suffix}",
        'is_active' => true,
    ]);
    $level->forceFill(['institution_id' => $school->id])->save();

    $shift = SchoolShift::create([
        'name' => "TURNO {$suffix}",
        'code' => "TUR-{$suffix}",
        'start_time' => '07:30:00',
        'end_time' => '13:30:00',
        'is_active' => true,
    ]);
    $shift->forceFill(['institution_id' => $school->id])->save();

    $year = SchoolYear::create([
        'name' => "2026-{$suffix}",
        'starts_at' => '2026-03-01',
        'ends_at' => '2026-12-20',
        'status' => SchoolYearStatus::ACTIVE,
        'is_current' => true,
        'is_active' => true,
    ]);
    $year->forceFill(['institution_id' => $school->id])->save();

    $classroom = Classroom::create([
        'educational_level_id' => $level->id,
        'school_shift_id' => $shift->id,
        'grade' => '1.º GRADO',
        'section' => 'A',
        'capacity' => $capacity,
        'is_active' => true,
    ]);
    $classroom->forceFill(['institution_id' => $school->id])->save();

    $director = User::factory()->create();
    grantMembership($director, $school, 'director');

    return [
        'school' => $school,
        'level' => $level,
        'shift' => $shift,
        'year' => $year,
        'classroom' => $classroom,
        'director' => $director,
    ];
}

test('isolates enrollments listings, statistics, vacancies, years, classrooms, and existing students between two schools', function () {
    $fixtureA = createEnrollmentTenantFixture('A', capacity: 10);
    $fixtureB = createEnrollmentTenantFixture('B', capacity: 5);

    // School A: 2 active enrollments (1 with DNI, 1 without DNI) + 1 withdrawn enrollment -> free_vacancies = 8
    $studentA1 = new Student(['code' => 'MAT-A-01', 'document_type' => 'DNI', 'document_number' => '70001111', 'first_name' => 'Ana', 'last_name' => 'Alvarez', 'status' => StudentStatus::Active]);
    $studentA1->forceFill(['institution_id' => $fixtureA['school']->id])->save();

    $studentA2 = new Student(['code' => 'MAT-A-02', 'first_name' => 'Bruno', 'last_name' => 'Acosta', 'status' => StudentStatus::Active]);
    $studentA2->forceFill(['institution_id' => $fixtureA['school']->id])->save();

    $studentA3 = new Student(['code' => 'MAT-A-03', 'first_name' => 'Carla', 'last_name' => 'Arce', 'status' => StudentStatus::Withdrawn]);
    $studentA3->forceFill(['institution_id' => $fixtureA['school']->id])->save();

    foreach ([
        [$studentA1->id, EnrollmentStatus::Active],
        [$studentA2->id, EnrollmentStatus::Active],
        [$studentA3->id, EnrollmentStatus::Withdrawn],
    ] as [$sid, $status]) {
        $enr = new StudentEnrollment([
            'student_id' => $sid,
            'classroom_id' => $fixtureA['classroom']->id,
            'school_year_id' => $fixtureA['year']->id,
            'status' => $status,
            'enrolled_at' => '2026-03-02',
        ]);
        $enr->forceFill(['institution_id' => $fixtureA['school']->id])->save();
    }

    // School B: 1 active enrollment with DNI -> free_vacancies = 4
    $studentB1 = new Student(['code' => 'MAT-B-01', 'document_type' => 'DNI', 'document_number' => '70002222', 'first_name' => 'Diego', 'last_name' => 'Benitez', 'status' => StudentStatus::Active]);
    $studentB1->forceFill(['institution_id' => $fixtureB['school']->id])->save();

    $enrB = new StudentEnrollment([
        'student_id' => $studentB1->id,
        'classroom_id' => $fixtureB['classroom']->id,
        'school_year_id' => $fixtureB['year']->id,
        'status' => EnrollmentStatus::Active,
        'enrolled_at' => '2026-03-03',
    ]);
    $enrB->forceFill(['institution_id' => $fixtureB['school']->id])->save();

    // 1. School A listing & create view
    $this->flushSession();
    $this->actingAs($fixtureA['director'])
        ->get(route('institutional.enrollments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/Enrollments')
            ->where('institutionName', 'COLEGIO A')
            ->where('selectedYearId', $fixtureA['year']->id)
            ->where('canManage', true)
            ->has('enrollments', 3)
            ->has('levels', 1)
            ->where('levels.0.id', $fixtureA['level']->id)
            ->has('shifts', 1)
            ->where('shifts.0.id', $fixtureA['shift']->id)
            ->has('schoolYears', 1)
            ->where('schoolYears.0.id', $fixtureA['year']->id)
            ->where('stats.total_enrollments', 3)
            ->where('stats.total_enrolled', 2)
            ->where('stats.total_capacity', 10)
            ->where('stats.free_vacancies', 8)
            ->where('stats.official_count', 1)
            ->where('stats.pending_docs_count', 1)
            ->where('stats.other_count', 1)
        );

    // Passing School B's school_year_id to School A must never leak School B's enrollments
    $this->actingAs($fixtureA['director'])
        ->get(route('institutional.enrollments.index', ['school_year_id' => $fixtureB['year']->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('enrollments', 0));

    $this->actingAs($fixtureA['director'])
        ->get(route('institutional.enrollments.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/enrollments/Create')
            ->where('institutionName', 'COLEGIO A')
            ->where('selectedYearId', $fixtureA['year']->id)
            ->where('suggestedSolicitudeCode', 'SOL-MAT-2026-A-00004')
            ->has('levels', 1)
            ->has('schoolYears', 1)
            ->has('existingStudents', 2)
            ->has('classrooms', 1)
            ->where('classrooms.0.id', $fixtureA['classroom']->id)
            ->where('classrooms.0.capacity', 10)
            ->where('classrooms.0.enrolled_count', 2)
            ->where('classrooms.0.free_vacancies', 8)
        );

    // 2. School B listing & create view
    $this->flushSession();
    $this->actingAs($fixtureB['director'])
        ->get(route('institutional.enrollments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/Enrollments')
            ->where('institutionName', 'COLEGIO B')
            ->where('selectedYearId', $fixtureB['year']->id)
            ->has('enrollments', 1)
            ->where('enrollments.0.student_id', $studentB1->id)
            ->where('stats.total_enrollments', 1)
            ->where('stats.total_enrolled', 1)
            ->where('stats.total_capacity', 5)
            ->where('stats.free_vacancies', 4)
        );

    $this->actingAs($fixtureB['director'])
        ->get(route('institutional.enrollments.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/enrollments/Create')
            ->where('institutionName', 'COLEGIO B')
            ->where('selectedYearId', $fixtureB['year']->id)
            ->where('suggestedSolicitudeCode', 'SOL-MAT-2026-B-00002')
            ->has('existingStudents', 1)
            ->where('existingStudents.0.id', $studentB1->id)
            ->has('classrooms', 1)
            ->where('classrooms.0.id', $fixtureB['classroom']->id)
            ->where('classrooms.0.capacity', 5)
            ->where('classrooms.0.enrolled_count', 1)
            ->where('classrooms.0.free_vacancies', 4)
        );
});

test('enrolls new and existing students with server institution_id and institutional photos while rejecting foreign students, classrooms, years, full rooms, and closed years', function () {
    Storage::fake('public');

    $fixtureA = createEnrollmentTenantFixture('A', capacity: 2);
    $fixtureB = createEnrollmentTenantFixture('B', capacity: 1);

    // 1. School A enrolls a new student with photo and spoofed institution_id
    $this->flushSession();
    $this->actingAs($fixtureA['director'])
        ->post(route('institutional.enrollments.store'), [
            'institution_id' => $fixtureB['school']->id,
            'first_name' => 'Valeria',
            'last_name' => 'Mendoza',
            'document_type' => 'DNI',
            'document_number' => '75556666',
            'classroom_id' => $fixtureA['classroom']->id,
            'school_year_id' => $fixtureA['year']->id,
            'enrolled_at' => '2026-03-04',
            'photo' => UploadedFile::fake()->image('valeria.jpg', 300, 300),
        ])
        ->assertRedirect(route('institutional.enrollments.index'))
        ->assertSessionHasNoErrors();

    $newStudentA = Student::where('institution_id', $fixtureA['school']->id)
        ->where('document_number', '75556666')
        ->firstOrFail();
    $newEnrollmentA = StudentEnrollment::where('student_id', $newStudentA->id)->firstOrFail();
    $expectedFirstCode = sprintf('ALU-%s-00001', date('Y'));

    expect((int) $newStudentA->institution_id)->toBe($fixtureA['school']->id)
        ->and($newStudentA->code)->toBe($expectedFirstCode)
        ->and($newStudentA->photo_path)->toStartWith("institutions/{$fixtureA['school']->id}/students/")
        ->and((int) $newEnrollmentA->institution_id)->toBe($fixtureA['school']->id);
    Storage::disk('public')->assertExists($newStudentA->photo_path);

    // 2. School A enrolls an existing student of School A with updated guardian and new photo
    $existingA = new Student([
        'code' => 'ALU-EXIST-A',
        'first_name' => 'Mateo',
        'last_name' => 'Salas',
        'status' => StudentStatus::Active,
    ]);
    $existingA->forceFill(['institution_id' => $fixtureA['school']->id])->save();

    $this->actingAs($fixtureA['director'])
        ->post(route('institutional.enrollments.store'), [
            'student_id' => $existingA->id,
            'classroom_id' => $fixtureA['classroom']->id,
            'school_year_id' => $fixtureA['year']->id,
            'guardian_name' => 'Rosa Salas',
            'photo' => UploadedFile::fake()->image('mateo.png', 300, 300),
        ])
        ->assertRedirect(route('institutional.enrollments.index'))
        ->assertSessionHasNoErrors();

    $existingA->refresh();
    $existingEnrollmentA = StudentEnrollment::where('student_id', $existingA->id)->firstOrFail();
    expect($existingA->guardian_name)->toBe('ROSA SALAS')
        ->and($existingA->photo_path)->toStartWith("institutions/{$fixtureA['school']->id}/students/")
        ->and((int) $existingEnrollmentA->institution_id)->toBe($fixtureA['school']->id);
    Storage::disk('public')->assertExists($existingA->photo_path);

    // 3. School B allows same DNI as School A, generates independent 00001 code, and fills its capacity=1 classroom
    $this->flushSession();
    $this->actingAs($fixtureB['director'])
        ->post(route('institutional.enrollments.store'), [
            'first_name' => 'Homónimo',
            'last_name' => 'Colegio B',
            'document_type' => 'DNI',
            'document_number' => '75556666',
            'classroom_id' => $fixtureB['classroom']->id,
            'school_year_id' => $fixtureB['year']->id,
        ])
        ->assertRedirect(route('institutional.enrollments.index'))
        ->assertSessionHasNoErrors();

    $newStudentB = Student::where('institution_id', $fixtureB['school']->id)
        ->where('document_number', '75556666')
        ->firstOrFail();
    expect($newStudentB->code)->toBe($expectedFirstCode)
        ->and((int) $newStudentB->institution_id)->toBe($fixtureB['school']->id);

    // 4. Cross-tenant rejections: foreign student_id -> 404; foreign classroom_id & school_year_id -> validation errors
    $this->actingAs($fixtureB['director'])
        ->post(route('institutional.enrollments.store'), [
            'student_id' => $existingA->id,
            'classroom_id' => $fixtureB['classroom']->id,
            'school_year_id' => $fixtureB['year']->id,
        ])
        ->assertNotFound();

    $unassignedB = new Student([
        'code' => 'ALU-UNASSIGNED-B',
        'first_name' => 'Elena',
        'last_name' => 'Vega',
        'status' => StudentStatus::Active,
    ]);
    $unassignedB->forceFill(['institution_id' => $fixtureB['school']->id])->save();

    $this->actingAs($fixtureB['director'])
        ->post(route('institutional.enrollments.store'), [
            'student_id' => $unassignedB->id,
            'classroom_id' => $fixtureA['classroom']->id,
            'school_year_id' => $fixtureA['year']->id,
        ])
        ->assertSessionHasErrors(['classroom_id', 'school_year_id']);

    $this->actingAs($fixtureB['director'])
        ->post(route('institutional.enrollments.store'), [
            'first_name' => 'Nuevo',
            'last_name' => 'Referencias Ajenas',
            'classroom_id' => $fixtureA['classroom']->id,
            'school_year_id' => $fixtureA['year']->id,
        ])
        ->assertSessionHasErrors(['classroom_id', 'school_year_id']);

    // 5. Classroom without vacancies and closed school year are rejected atomically
    $this->actingAs($fixtureB['director'])
        ->post(route('institutional.enrollments.store'), [
            'student_id' => $unassignedB->id,
            'classroom_id' => $fixtureB['classroom']->id, // already at 1/1 capacity
            'school_year_id' => $fixtureB['year']->id,
            'guardian_name' => 'No Debe Persistir',
        ])
        ->assertSessionHasErrors(['classroom_id']);

    expect($unassignedB->fresh()->guardian_name)->toBeNull()
        ->and(StudentEnrollment::where('student_id', $unassignedB->id)->count())->toBe(0);

    $openRoomB = Classroom::create([
        'educational_level_id' => $fixtureB['level']->id,
        'school_shift_id' => $fixtureB['shift']->id,
        'grade' => '2.º GRADO',
        'section' => 'A',
        'capacity' => 20,
        'is_active' => true,
    ]);
    $openRoomB->forceFill(['institution_id' => $fixtureB['school']->id])->save();

    $closedYearB = SchoolYear::create([
        'name' => '2024-B',
        'starts_at' => '2024-03-01',
        'ends_at' => '2024-12-20',
        'status' => SchoolYearStatus::CLOSED,
        'is_current' => false,
        'is_active' => false,
    ]);
    $closedYearB->forceFill(['institution_id' => $fixtureB['school']->id])->save();

    $this->actingAs($fixtureB['director'])
        ->post(route('institutional.enrollments.store'), [
            'student_id' => $unassignedB->id,
            'classroom_id' => $openRoomB->id,
            'school_year_id' => $closedYearB->id,
        ])
        ->assertSessionHasErrors(['school_year_id']);
});

test('enforces independent institutional.enrollments.view and institutional.enrollments.create permissions without breaking student profile enrollment', function () {
    $fixture = createEnrollmentTenantFixture('PERM', capacity: 15);

    $student = new Student([
        'code' => 'ALU-PERM-ENR',
        'first_name' => 'Lucia',
        'last_name' => 'Ramos',
        'status' => StudentStatus::Active,
    ]);
    $student->forceFill(['institution_id' => $fixture['school']->id])->save();

    // 1. Legacy admin without membership gets 403 on all 3 routes
    $nonMember = User::factory()->create(['role' => 'admin', 'permissions' => ['*']]);
    $this->flushSession();
    $this->actingAs($nonMember)->get(route('institutional.enrollments.index'))->assertForbidden();
    $this->actingAs($nonMember)->get(route('institutional.enrollments.create'))->assertForbidden();
    $this->actingAs($nonMember)->post(route('institutional.enrollments.store'), [
        'student_id' => $student->id,
        'classroom_id' => $fixture['classroom']->id,
        'school_year_id' => $fixture['year']->id,
    ])->assertForbidden();

    // 2. User with ONLY institutional.enrollments.view can list (canManage=false), cannot open create or store
    $viewOnly = User::factory()->create();
    grantMembership($viewOnly, $fixture['school'], 'assistant');
    DB::table('institution_user')
        ->where('user_id', $viewOnly->id)
        ->where('institution_id', $fixture['school']->id)
        ->update(['permissions' => json_encode(['institutional.enrollments.view'])]);

    $this->flushSession();
    $this->actingAs($viewOnly)
        ->get(route('institutional.enrollments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('canManage', false));
    $this->actingAs($viewOnly)->get(route('institutional.enrollments.create'))->assertForbidden();
    $this->actingAs($viewOnly)->post(route('institutional.enrollments.store'), [
        'student_id' => $student->id,
        'classroom_id' => $fixture['classroom']->id,
        'school_year_id' => $fixture['year']->id,
    ])->assertForbidden();

    // 3. User with ONLY institutional.enrollments.create cannot list index, CAN open create & store, and does NOT gain students.update on profile enrollment
    $createOnly = User::factory()->create();
    grantMembership($createOnly, $fixture['school'], 'assistant');
    DB::table('institution_user')
        ->where('user_id', $createOnly->id)
        ->where('institution_id', $fixture['school']->id)
        ->update(['permissions' => json_encode(['institutional.enrollments.create'])]);

    $this->flushSession();
    $this->actingAs($createOnly)->get(route('institutional.enrollments.index'))->assertForbidden();
    $this->actingAs($createOnly)->get(route('institutional.enrollments.create'))->assertOk();
    $this->actingAs($createOnly)
        ->post(route('institutional.students.enrollments.store', $student), [
            'classroom_id' => $fixture['classroom']->id,
            'school_year_id' => $fixture['year']->id,
        ])
        ->assertForbidden();

    $this->actingAs($createOnly)
        ->post(route('institutional.enrollments.store'), [
            'student_id' => $student->id,
            'classroom_id' => $fixture['classroom']->id,
            'school_year_id' => $fixture['year']->id,
        ])
        ->assertRedirect(route('institutional.enrollments.index'))
        ->assertSessionHasNoErrors();

    expect(StudentEnrollment::where('student_id', $student->id)->where('institution_id', $fixture['school']->id)->exists())->toBeTrue();
});
