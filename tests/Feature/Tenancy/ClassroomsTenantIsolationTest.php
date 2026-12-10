<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('isolates classrooms CRUD, cross-tenant parent validation, and listing between two schools', function (): void {
    $instA = Institution::create([
        'name' => 'I.E. AULAS A',
        'country' => 'PERU',
        'address' => 'DIR A',
        'is_active' => true,
    ]);

    $instB = Institution::create([
        'name' => 'I.E. AULAS B',
        'country' => 'PERU',
        'address' => 'DIR B',
        'is_active' => true,
    ]);

    $levelAId = DB::table('educational_levels')->insertGetId([
        'institution_id' => $instA->id,
        'name' => 'PRIMARIA',
        'code' => 'PRI',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $levelBId = DB::table('educational_levels')->insertGetId([
        'institution_id' => $instB->id,
        'name' => 'PRIMARIA',
        'code' => 'PRI',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $gradeAId = DB::table('grades')->insertGetId([
        'institution_id' => $instA->id,
        'educational_level_id' => $levelAId,
        'name' => '1RO',
        'code' => '1P',
        'display_order' => 1,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $gradeBId = DB::table('grades')->insertGetId([
        'institution_id' => $instB->id,
        'educational_level_id' => $levelBId,
        'name' => '1RO',
        'code' => '1P',
        'display_order' => 1,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $shiftAId = DB::table('school_shifts')->insertGetId([
        'institution_id' => $instA->id,
        'name' => 'MAÑANA',
        'code' => 'MORNING',
        'start_time' => '07:30:00',
        'end_time' => '13:00:00',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $shiftBId = DB::table('school_shifts')->insertGetId([
        'institution_id' => $instB->id,
        'name' => 'MAÑANA',
        'code' => 'MORNING',
        'start_time' => '07:30:00',
        'end_time' => '13:00:00',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $directorA = User::factory()->create();
    $directorB = User::factory()->create();

    DB::table('institution_user')->insert([
        [
            'institution_id' => $instA->id,
            'user_id' => $directorA->id,
            'role' => 'director',
            'is_active' => true,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'institution_id' => $instB->id,
            'user_id' => $directorB->id,
            'role' => 'director',
            'is_active' => true,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    // 1. School A creates classroom 1RO A with code A-101
    $this->actingAs($directorA)
        ->post('/institutional/classrooms', [
            'educational_level_id' => $levelAId,
            'grade_id' => $gradeAId,
            'school_shift_id' => $shiftAId,
            'grade' => '1RO',
            'section' => 'A',
            'code' => 'A-101',
            'capacity' => 30,
        ])
        ->assertRedirect();

    $classroomA = DB::table('classrooms')->where('institution_id', $instA->id)->where('section', 'A')->first();
    expect($classroomA)->not->toBeNull()
        ->and((int) $classroomA->capacity)->toBe(30);

    $this->flushSession();

    // 2. School B cannot reference School A's level, grade, or shift
    $this->actingAs($directorB)
        ->post('/institutional/classrooms', [
            'educational_level_id' => $levelAId,
            'grade_id' => $gradeAId,
            'school_shift_id' => $shiftAId,
            'grade' => '1RO',
            'section' => 'A',
            'code' => 'A-101',
            'capacity' => 28,
        ])
        ->assertSessionHasErrors(['educational_level_id', 'grade_id', 'school_shift_id']);

    // 3. School B creates its own 1RO A with the same room code A-101
    $this->actingAs($directorB)
        ->post('/institutional/classrooms', [
            'educational_level_id' => $levelBId,
            'grade_id' => $gradeBId,
            'school_shift_id' => $shiftBId,
            'grade' => '1RO',
            'section' => 'A',
            'code' => 'A-101',
            'capacity' => 28,
        ])
        ->assertRedirect();

    $classroomB = DB::table('classrooms')->where('institution_id', $instB->id)->where('section', 'A')->first();
    expect($classroomB)->not->toBeNull()
        ->and((int) $classroomB->capacity)->toBe(28);

    // 4. Listing returns only each school's own classrooms
    $this->flushSession();
    $this->actingAs($directorA)
        ->get('/institutional/structure/classrooms')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/structure/Classrooms')
            ->has('levels', 1)
            ->where('levels.0.id', $levelAId)
            ->where('levels.0.classrooms.0.id', $classroomA->id)
        );

    $this->flushSession();
    $this->actingAs($directorB)
        ->get('/institutional/structure/classrooms')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/structure/Classrooms')
            ->has('levels', 1)
            ->where('levels.0.id', $levelBId)
            ->where('levels.0.classrooms.0.id', $classroomB->id)
        );

    // 5. Director B cannot edit, update, or delete School A's classroom
    $this->actingAs($directorB)->get("/institutional/structure/classrooms/{$classroomA->id}/edit")->assertNotFound();
    $this->actingAs($directorB)->put("/institutional/classrooms/{$classroomA->id}", [
        'grade' => '1RO',
        'section' => 'Z',
        'capacity' => 25,
    ])->assertNotFound();
    $this->actingAs($directorB)->delete("/institutional/classrooms/{$classroomA->id}")->assertNotFound();

    // 6. Director B updates and deletes its own classroom
    $this->actingAs($directorB)
        ->put("/institutional/classrooms/{$classroomB->id}", [
            'grade' => '1RO',
            'section' => 'B',
            'code' => 'A-101',
            'capacity' => 32,
        ])
        ->assertRedirect();

    expect(DB::table('classrooms')->where('id', $classroomB->id)->value('section'))->toBe('B')
        ->and(DB::table('classrooms')->where('id', $classroomB->id)->value('code'))->toBe('A-101')
        ->and((int) DB::table('classrooms')->where('id', $classroomB->id)->value('capacity'))->toBe(32);

    expect(DB::table('classrooms')->where('id', $classroomA->id)->value('section'))->toBe('A')
        ->and(DB::table('classrooms')->where('id', $classroomA->id)->value('code'))->toBe('A-101');

    $this->actingAs($directorB)
        ->delete("/institutional/classrooms/{$classroomB->id}")
        ->assertRedirect();

    expect(DB::table('classrooms')->where('id', $classroomB->id)->exists())->toBeFalse()
        ->and(DB::table('classrooms')->where('id', $classroomA->id)->exists())->toBeTrue();
});

test('isolates classroom auxiliary props (school year, students, enrollments) between two schools', function (): void {
    $instA = Institution::create([
        'name' => 'I.E. AUX A',
        'country' => 'PERU',
        'address' => 'DIR A',
        'is_active' => true,
    ]);

    $instB = Institution::create([
        'name' => 'I.E. AUX B',
        'country' => 'PERU',
        'address' => 'DIR B',
        'is_active' => true,
    ]);

    $seedSchool = function (Institution $institution, string $suffix): array {
        $yearId = DB::table('school_years')->insertGetId([
            'institution_id' => $institution->id,
            'name' => "2026 {$suffix}",
            'code' => "2026{$suffix}",
            'starts_at' => '2026-03-01',
            'ends_at' => '2026-12-20',
            'status' => 'ACTIVE',
            'is_active' => true,
            'is_current' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $levelId = DB::table('educational_levels')->insertGetId([
            'institution_id' => $institution->id,
            'name' => 'PRIMARIA',
            'code' => 'PRI',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $gradeId = DB::table('grades')->insertGetId([
            'institution_id' => $institution->id,
            'educational_level_id' => $levelId,
            'name' => '1RO',
            'code' => '1P',
            'display_order' => 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $shiftId = DB::table('school_shifts')->insertGetId([
            'institution_id' => $institution->id,
            'name' => 'MAÑANA',
            'code' => 'MORNING',
            'start_time' => '07:30:00',
            'end_time' => '13:00:00',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $classroomId = DB::table('classrooms')->insertGetId([
            'institution_id' => $institution->id,
            'educational_level_id' => $levelId,
            'grade_id' => $gradeId,
            'school_shift_id' => $shiftId,
            'grade' => '1RO',
            'section' => 'A',
            'capacity' => 30,
            'is_active' => true,
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $enrolledStudentId = DB::table('students')->insertGetId([
            'institution_id' => $institution->id,
            'code' => "EST-{$suffix}-1",
            'first_name' => "ALUMNO {$suffix}",
            'last_name' => "MATRICULADO {$suffix}",
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $freeStudentId = DB::table('students')->insertGetId([
            'institution_id' => $institution->id,
            'code' => "EST-{$suffix}-2",
            'first_name' => "ALUMNO {$suffix}",
            'last_name' => "LIBRE {$suffix}",
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $enrollmentId = DB::table('student_enrollments')->insertGetId([
            'institution_id' => $institution->id,
            'student_id' => $enrolledStudentId,
            'classroom_id' => $classroomId,
            'school_year_id' => $yearId,
            'status' => 'ACTIVE',
            'enrolled_at' => '2026-03-01',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return compact('yearId', 'classroomId', 'enrolledStudentId', 'freeStudentId', 'enrollmentId');
    };

    // School B is seeded first so that any unscoped "first()" lookup would leak its data.
    $schoolB = $seedSchool($instB, 'B');
    $schoolA = $seedSchool($instA, 'A');

    $directorA = User::factory()->create();
    DB::table('institution_user')->insert([
        'institution_id' => $instA->id,
        'user_id' => $directorA->id,
        'role' => 'director',
        'is_active' => true,
        'is_default' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $studentIds = fn ($students): array => collect($students)->pluck('id')->map(fn ($id) => (int) $id)->all();

    // Index: currentSchoolYear and classroomStudents belong only to School A
    $this->actingAs($directorA)
        ->get('/institutional/structure/classrooms')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/structure/Classrooms')
            ->where('currentSchoolYear.id', $schoolA['yearId'])
            ->where('currentSchoolYear.name', '2026 A')
            ->has("classroomStudents.{$schoolA['classroomId']}", 1)
            ->where("classroomStudents.{$schoolA['classroomId']}.0.id", $schoolA['enrolledStudentId'])
            ->where("classroomStudents.{$schoolA['classroomId']}.0.enrollment_id", $schoolA['enrollmentId'])
            ->missing("classroomStudents.{$schoolB['classroomId']}")
        );

    // Create: availableStudents and currentSchoolYear belong only to School A
    $this->actingAs($directorA)
        ->get('/institutional/structure/classrooms/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/structure/classrooms/Create')
            ->where('currentSchoolYear.id', $schoolA['yearId'])
            ->where('availableStudents', function ($students) use ($studentIds, $schoolA, $schoolB): bool {
                $ids = $studentIds($students);

                return in_array($schoolA['enrolledStudentId'], $ids, true)
                    && in_array($schoolA['freeStudentId'], $ids, true)
                    && ! in_array($schoolB['enrolledStudentId'], $ids, true)
                    && ! in_array($schoolB['freeStudentId'], $ids, true);
            })
            ->where('availableStudents', function ($students) use ($schoolA): bool {
                $enrolledA = collect($students)->firstWhere('id', $schoolA['enrolledStudentId']);

                return $enrolledA !== null
                    && (int) $enrolledA['current_classroom_id'] === $schoolA['classroomId']
                    && $enrolledA['payment_status'] === 'AL DÍA';
            })
        );

    // Edit: classroomStudents, availableStudents and currentSchoolYear belong only to School A
    $this->actingAs($directorA)
        ->get("/institutional/structure/classrooms/{$schoolA['classroomId']}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/structure/classrooms/Edit')
            ->where('classroom.id', $schoolA['classroomId'])
            ->where('currentSchoolYear.id', $schoolA['yearId'])
            ->has('classroomStudents', 1)
            ->where('classroomStudents.0.id', $schoolA['enrolledStudentId'])
            ->where('classroomStudents.0.enrollment_id', $schoolA['enrollmentId'])
            ->where('availableStudents', function ($students) use ($studentIds, $schoolA, $schoolB): bool {
                $ids = $studentIds($students);

                return in_array($schoolA['freeStudentId'], $ids, true)
                    && ! in_array($schoolB['enrolledStudentId'], $ids, true)
                    && ! in_array($schoolB['freeStudentId'], $ids, true);
            })
        );

    // Director A cannot open School B's classroom edit page
    $this->actingAs($directorA)
        ->get("/institutional/structure/classrooms/{$schoolB['classroomId']}/edit")
        ->assertNotFound();

    // Creating with students writes their enrollment under the active institution.
    $this->actingAs($directorA)
        ->post('/institutional/classrooms', [
            'educational_level_id' => DB::table('classrooms')->where('id', $schoolA['classroomId'])->value('educational_level_id'),
            'grade_id' => DB::table('classrooms')->where('id', $schoolA['classroomId'])->value('grade_id'),
            'school_shift_id' => DB::table('classrooms')->where('id', $schoolA['classroomId'])->value('school_shift_id'),
            'grade' => '1RO',
            'section' => 'B',
            'capacity' => 30,
            'student_ids' => [$schoolA['freeStudentId']],
        ])
        ->assertRedirect();

    $newClassroom = DB::table('classrooms')->where('institution_id', $instA->id)->where('section', 'B')->first();
    $newEnrollment = DB::table('student_enrollments')->where('student_id', $schoolA['freeStudentId'])->first();
    expect($newClassroom)->not->toBeNull()
        ->and($newEnrollment)->not->toBeNull()
        ->and((int) $newEnrollment->institution_id)->toBe((int) $instA->id)
        ->and((int) $newEnrollment->classroom_id)->toBe((int) $newClassroom->id);

    // A cross-institution student is rejected before any enrollment is changed.
    $beforeEnrollments = DB::table('student_enrollments')->orderBy('id')->get()->toArray();
    $this->actingAs($directorA)
        ->put("/institutional/classrooms/{$schoolA['classroomId']}", [
            'grade' => '1RO',
            'section' => 'A',
            'student_ids' => [$schoolB['freeStudentId']],
        ])
        ->assertSessionHasErrors(['student_ids.0']);
    expect(DB::table('student_enrollments')->orderBy('id')->get()->toArray())->toEqual($beforeEnrollments);
});

test('forbids classrooms access for unauthorized roles or users without membership', function (): void {
    $instA = Institution::create([
        'name' => 'I.E. AULAS A',
        'country' => 'PERU',
        'address' => 'DIR A',
        'is_active' => true,
    ]);

    $guardian = User::factory()->create();
    DB::table('institution_user')->insert([
        'institution_id' => $instA->id,
        'user_id' => $guardian->id,
        'role' => 'guardian',
        'is_active' => true,
        'is_default' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($guardian)->get('/institutional/structure/classrooms')->assertForbidden();

    $withoutMembership = User::factory()->create();
    $this->actingAs($withoutMembership)->get('/institutional/structure/classrooms')->assertForbidden();
});
