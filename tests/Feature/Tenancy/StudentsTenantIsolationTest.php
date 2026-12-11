<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentStatusLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;

test('student reads, filters and workbook contain only the active school', function (string $base) {
    foreach (['A', 'B'] as $key) {
        $school = Institution::create(['name' => "ESCUELA $key", 'address' => 'DIR', 'country' => 'PERU', 'is_active' => true]);
        $owned = ['institution_id' => $school->id];
        $level = DB::table('educational_levels')->insertGetId($owned + ['name' => "NIVEL $key", 'code' => 'PRI', 'is_active' => true]);
        $room = DB::table('classrooms')->insertGetId($owned + ['educational_level_id' => $level, 'grade' => '1RO', 'section' => 'A', 'is_active' => true]);
        $year = DB::table('school_years')->insertGetId($owned + ['name' => "2026 $key", 'starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_active' => true]);
        $id = DB::table('students')->insertGetId($owned + ['code' => "EST-$key", 'first_name' => "ALUMNO $key", 'last_name' => 'PRUEBA', 'status' => 'ACTIVE']);
        DB::table('student_enrollments')->insert($owned + ['student_id' => $id, 'school_year_id' => $year, 'classroom_id' => $room, 'enrolled_at' => '2026-03-01', 'status' => 'ACTIVE']);
        $ids[$key] = $id;
    }
    $this->actingAs(User::factory()->create())->get($base)->assertForbidden();
    $viewer = User::factory()->create();
    grantMembership($viewer, $school, 'assistant');
    $this->actingAs($viewer);
    $this->followingRedirects()->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('students.data', 1)->where('students.data.0.id', $ids['B'])
        ->where('students.data.0.current_enrollment.school_year.id', $year)
        ->where('stats.total_students', 1)
        ->has('formData.school_years', 1)->where('formData.school_years.0.id', $year)
        ->has('formData.educational_levels', 1)->where('formData.educational_levels.0.id', $level)
        ->has('formData.educational_levels.0.classrooms', 1)->where('formData.educational_levels.0.classrooms.0.id', $room));
    $this->followingRedirects()->get($base.'?search=EST-A')->assertInertia(fn (Assert $page) => $page->has('students.data', 0));
    $this->get("$base/{$ids['A']}")->assertNotFound();
    $this->get("$base/{$ids['A']}/edit")->assertNotFound();

    $download = $this->get("$base/export")->assertOk();
    $book = IOFactory::load($download->baseResponse->getFile()->getPathname());
    $sheet = $book->getActiveSheet();
    expect($sheet->getHighestDataRow())->toBe(2)
        ->and($sheet->getCell('A2')->getValue())->toBe('EST-B')
        ->and($sheet->getCell('L2')->getValue())->toBe('2026 B');
    $book->disconnectWorksheets();
})->with(['/institutional/students', '/students']);

function createIsolatedStudentWriteFixture(string $suffix): array
{
    $school = Institution::create([
        'name' => "COLEGIO ESCRITURA {$suffix}",
        'address' => "AV. {$suffix} 100",
        'country' => 'PERU',
        'is_active' => true,
    ]);

    $owned = ['institution_id' => $school->id];

    $levelId = DB::table('educational_levels')->insertGetId($owned + [
        'name' => "PRIMARIA {$suffix}",
        'code' => "PRI-{$suffix}",
        'is_active' => true,
    ]);

    $classroomId = DB::table('classrooms')->insertGetId($owned + [
        'educational_level_id' => $levelId,
        'grade' => '1RO',
        'section' => 'A',
        'capacity' => 25,
        'is_active' => true,
    ]);

    $schoolYearId = DB::table('school_years')->insertGetId($owned + [
        'name' => '2026',
        'starts_at' => '2026-03-01',
        'ends_at' => '2026-12-20',
        'status' => 'ACTIVE',
        'is_current' => true,
        'is_active' => true,
    ]);

    $director = User::factory()->create();
    grantMembership($director, $school, 'director');

    return [
        'school' => $school,
        'levelId' => $levelId,
        'classroomId' => $classroomId,
        'schoolYearId' => $schoolYearId,
        'director' => $director,
    ];
}

test('student creation isolates codes, document uniqueness by type, foreign classrooms/years, photos, and persists server institution_id', function (string $base) {
    Storage::fake('public');

    $fixtureA = createIsolatedStudentWriteFixture('A');
    $fixtureB = createIsolatedStudentWriteFixture('B');

    // 1. Institution A creates student with auto-generated code, photo, initial enrollment, and spoofed institution_id
    $photoA = UploadedFile::fake()->image('alumno-a.jpg', 300, 300);

    $this->actingAs($fixtureA['director'])
        ->post($base, [
            'institution_id' => $fixtureB['school']->id,
            'document_type' => 'DNI',
            'document_number' => '71234567',
            'first_name' => 'Valeria',
            'last_name' => 'Quispe',
            'classroom_id' => $fixtureA['classroomId'],
            'school_year_id' => $fixtureA['schoolYearId'],
            'enrolled_at' => '2026-03-05',
            'photo' => $photoA,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $studentA = Student::where('institution_id', $fixtureA['school']->id)
        ->where('document_number', '71234567')
        ->firstOrFail();

    $expectedFirstCode = sprintf('ALU-%s-00001', date('Y'));
    expect((int) $studentA->institution_id)->toBe($fixtureA['school']->id)
        ->and($studentA->code)->toBe($expectedFirstCode)
        ->and($studentA->photo_path)->toStartWith("institutions/{$fixtureA['school']->id}/students/");

    Storage::disk('public')->assertExists($studentA->photo_path);

    $initialEnrollmentA = StudentEnrollment::where('student_id', $studentA->id)->firstOrFail();
    expect((int) $initialEnrollmentA->institution_id)->toBe($fixtureA['school']->id)
        ->and((int) $initialEnrollmentA->classroom_id)->toBe($fixtureA['classroomId'])
        ->and((int) $initialEnrollmentA->school_year_id)->toBe($fixtureA['schoolYearId']);

    // 2. Duplicate DNI within same school A is rejected, but same number with different document_type (CE) is allowed
    $this->actingAs($fixtureA['director'])
        ->post($base, [
            'document_type' => 'DNI',
            'document_number' => '71234567',
            'first_name' => 'Duplicado',
            'last_name' => 'Mismo Colegio',
        ])
        ->assertSessionHasErrors(['document_number']);

    $this->actingAs($fixtureA['director'])
        ->post($base, [
            'document_type' => 'CE',
            'document_number' => '71234567',
            'first_name' => 'Extranjeria',
            'last_name' => 'Mismo Numero',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    // Duplicate code within same school A is rejected
    $this->actingAs($fixtureA['director'])
        ->post($base, [
            'code' => $expectedFirstCode,
            'first_name' => 'Codigo',
            'last_name' => 'Repetido',
        ])
        ->assertSessionHasErrors(['code']);

    // Soft-deleted student DNI in school A does not block re-registering that DNI in school A
    $softDeletedInA = new Student([
        'code' => 'ALU-SOFT-DEL-A',
        'document_type' => 'DNI',
        'document_number' => '79998888',
        'first_name' => 'Eliminado',
        'last_name' => 'Temporal',
        'status' => StudentStatus::Active,
    ]);
    $softDeletedInA->forceFill(['institution_id' => $fixtureA['school']->id])->save();
    $softDeletedInA->delete();

    $this->actingAs($fixtureA['director'])
        ->post($base, [
            'document_type' => 'DNI',
            'document_number' => '79998888',
            'first_name' => 'Reingreso',
            'last_name' => 'Valido',
        ])
        ->assertSessionHasNoErrors();

    // 3. Institution B allows the exact same DNI, starts its own independent code sequence at 00001, and stores photo in B's folder
    $photoB = UploadedFile::fake()->image('alumno-b.png', 300, 300);

    $this->flushSession();
    $this->actingAs($fixtureB['director'])
        ->post($base, [
            'document_type' => 'DNI',
            'document_number' => '71234567',
            'first_name' => 'Mateo',
            'last_name' => 'Huaman',
            'classroom_id' => $fixtureB['classroomId'],
            'school_year_id' => $fixtureB['schoolYearId'],
            'photo' => $photoB,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $studentB = Student::where('institution_id', $fixtureB['school']->id)
        ->where('document_number', '71234567')
        ->firstOrFail();

    expect((int) $studentB->institution_id)->toBe($fixtureB['school']->id)
        ->and($studentB->code)->toBe($expectedFirstCode)
        ->and($studentB->id)->not->toBe($studentA->id)
        ->and($studentB->photo_path)->toStartWith("institutions/{$fixtureB['school']->id}/students/");

    Storage::disk('public')->assertExists($studentB->photo_path);

    // 4. Institution B rejects foreign classroom_id and foreign school_year_id from Institution A during creation
    $this->actingAs($fixtureB['director'])
        ->post($base, [
            'first_name' => 'Intento',
            'last_name' => 'Aula Ajena',
            'classroom_id' => $fixtureA['classroomId'],
            'school_year_id' => $fixtureA['schoolYearId'],
        ])
        ->assertSessionHasErrors(['classroom_id', 'school_year_id']);
})->with(['/institutional/students', '/students']);

test('cross-tenant updates, status changes, and profile enrollments return 404 while own-tenant writes persist institution_id and preserve legacy photos', function (string $base) {
    Storage::fake('public');

    $fixtureA = createIsolatedStudentWriteFixture('A');
    $fixtureB = createIsolatedStudentWriteFixture('B');

    $legacyPhotoPath = Storage::disk('public')->putFile(
        'students',
        UploadedFile::fake()->image('legacy.jpg', 200, 200)
    );

    $studentA = new Student([
        'code' => 'ALU-A-001',
        'document_type' => 'DNI',
        'document_number' => '70001111',
        'first_name' => 'Lucia',
        'last_name' => 'Paredes',
        'photo_path' => $legacyPhotoPath,
        'status' => StudentStatus::Active,
    ]);
    $studentA->forceFill(['institution_id' => $fixtureA['school']->id])->save();

    $studentB = new Student([
        'code' => 'ALU-B-001',
        'document_type' => 'DNI',
        'document_number' => '70002222',
        'first_name' => 'Carlos',
        'last_name' => 'Rojas',
        'status' => StudentStatus::Active,
    ]);
    $studentB->forceFill(['institution_id' => $fixtureB['school']->id])->save();

    // Legacy photo remains functional before and after non-photo updates
    expect($studentA->photo_url)->toContain($legacyPhotoPath);

    $this->actingAs($fixtureA['director'])
        ->put("{$base}/{$studentA->id}", [
            'institution_id' => $fixtureB['school']->id,
            'code' => 'ALU-B-001', // Same code as B is allowed in A
            'document_type' => 'DNI',
            'document_number' => '70002222', // Same DNI as B is allowed in A
            'first_name' => 'Lucia Maria',
            'last_name' => 'Paredes',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $studentA->refresh();
    expect((int) $studentA->institution_id)->toBe($fixtureA['school']->id)
        ->and($studentA->photo_path)->toBe($legacyPhotoPath)
        ->and($studentA->photo_url)->toContain($legacyPhotoPath);
    Storage::disk('public')->assertExists($legacyPhotoPath);

    // Replacing legacy photo deletes old file and stores new photo under institutions/{id}/students/
    $replacementPhoto = UploadedFile::fake()->image('nueva.webp', 250, 250);
    $this->actingAs($fixtureA['director'])
        ->put("{$base}/{$studentA->id}", [
            'code' => $studentA->code,
            'document_type' => 'DNI',
            'document_number' => $studentA->document_number,
            'first_name' => 'Lucia Maria',
            'last_name' => 'Paredes',
            'photo' => $replacementPhoto,
        ])
        ->assertSessionHasNoErrors();

    $studentA->refresh();
    expect($studentA->photo_path)->toStartWith("institutions/{$fixtureA['school']->id}/students/");
    Storage::disk('public')->assertMissing($legacyPhotoPath);
    Storage::disk('public')->assertExists($studentA->photo_path);

    // Institution B cannot edit, change status, or enroll Institution A's student (all return 404)
    $this->flushSession();
    $this->actingAs($fixtureB['director'])
        ->put("{$base}/{$studentA->id}", [
            'first_name' => 'Hackeado',
            'last_name' => 'Desde B',
        ])
        ->assertNotFound();

    $this->actingAs($fixtureB['director'])
        ->patch("{$base}/{$studentA->id}/status", [
            'status' => 'WITHDRAWN',
            'reason' => 'Intento cruzado no autorizado',
        ])
        ->assertNotFound();

    $this->actingAs($fixtureB['director'])
        ->post("{$base}/{$studentA->id}/enrollments", [
            'classroom_id' => $fixtureB['classroomId'],
            'school_year_id' => $fixtureB['schoolYearId'],
        ])
        ->assertNotFound();

    expect($studentA->fresh()->first_name)->toBe('LUCIA MARIA')
        ->and($studentA->fresh()->status)->toBe(StudentStatus::Active)
        ->and(StudentStatusLog::where('student_id', $studentA->id)->count())->toBe(0)
        ->and(StudentEnrollment::where('student_id', $studentA->id)->count())->toBe(0);

    // Institution B cannot enroll its own student into Institution A's classroom or school year
    $this->actingAs($fixtureB['director'])
        ->post("{$base}/{$studentB->id}/enrollments", [
            'classroom_id' => $fixtureA['classroomId'],
            'school_year_id' => $fixtureA['schoolYearId'],
        ])
        ->assertSessionHasErrors(['classroom_id', 'school_year_id']);

    expect(StudentEnrollment::where('student_id', $studentB->id)->count())->toBe(0);

    // Institution B enrolling its own student from profile persists institution_id
    $this->actingAs($fixtureB['director'])
        ->post("{$base}/{$studentB->id}/enrollments", [
            'institution_id' => $fixtureA['school']->id,
            'classroom_id' => $fixtureB['classroomId'],
            'school_year_id' => $fixtureB['schoolYearId'],
            'enrolled_at' => '2026-03-10',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $enrollmentB = StudentEnrollment::where('student_id', $studentB->id)->firstOrFail();
    expect((int) $enrollmentB->institution_id)->toBe($fixtureB['school']->id)
        ->and((int) $enrollmentB->classroom_id)->toBe($fixtureB['classroomId'])
        ->and((int) $enrollmentB->school_year_id)->toBe($fixtureB['schoolYearId']);

    // Institution B changing status of its own student persists institution_id in StudentStatusLog
    $this->actingAs($fixtureB['director'])
        ->patch("{$base}/{$studentB->id}/status", [
            'institution_id' => $fixtureA['school']->id,
            'status' => 'INACTIVE',
            'reason' => 'Licencia por salud justificada',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $statusLogB = StudentStatusLog::where('student_id', $studentB->id)->firstOrFail();
    expect((int) $statusLogB->institution_id)->toBe($fixtureB['school']->id)
        ->and($statusLogB->previous_status)->toBe('ACTIVE')
        ->and($statusLogB->new_status)->toBe('INACTIVE');
})->with(['/institutional/students', '/students']);

test('enforces 403 for missing membership or missing granular student write permissions on primary and compatibility routes', function (string $base) {
    $fixtureA = createIsolatedStudentWriteFixture('A');
    $fixtureB = createIsolatedStudentWriteFixture('B');

    $studentA = new Student([
        'code' => 'ALU-PERM-A1',
        'first_name' => 'Elena',
        'last_name' => 'Mendoza',
        'status' => StudentStatus::Active,
    ]);
    $studentA->forceFill(['institution_id' => $fixtureA['school']->id])->save();

    $studentB = new Student([
        'code' => 'ALU-PERM-B1',
        'first_name' => 'Diego',
        'last_name' => 'Salazar',
        'status' => StudentStatus::Active,
    ]);
    $studentB->forceFill(['institution_id' => $fixtureB['school']->id])->save();

    // 1. Legacy admin without institution_user membership gets 403 on all write endpoints
    $nonMemberAdmin = User::factory()->create([
        'role' => 'admin',
        'permissions' => ['*'],
    ]);

    $this->actingAs($nonMemberAdmin)->post($base, ['first_name' => 'Test', 'last_name' => 'Uno'])->assertForbidden();
    $this->actingAs($nonMemberAdmin)->put("{$base}/{$studentA->id}", ['first_name' => 'Test', 'last_name' => 'Uno'])->assertForbidden();
    $this->actingAs($nonMemberAdmin)->patch("{$base}/{$studentA->id}/status", ['status' => 'INACTIVE', 'reason' => 'Motivo valido'])->assertForbidden();
    $this->actingAs($nonMemberAdmin)->post("{$base}/{$studentA->id}/enrollments", [
        'classroom_id' => $fixtureA['classroomId'],
        'school_year_id' => $fixtureA['schoolYearId'],
    ])->assertForbidden();

    // 2. Member with only students.view (assistant) gets 403 on all write endpoints (including against foreign resources)
    $assistantA = User::factory()->create();
    grantMembership($assistantA, $fixtureA['school'], 'assistant');

    $this->flushSession();
    $this->actingAs($assistantA)->post($base, ['first_name' => 'Test', 'last_name' => 'Dos'])->assertForbidden();
    $this->actingAs($assistantA)->put("{$base}/{$studentA->id}", ['first_name' => 'Test', 'last_name' => 'Dos'])->assertForbidden();
    $this->actingAs($assistantA)->put("{$base}/{$studentB->id}", ['first_name' => 'Test', 'last_name' => 'Dos'])->assertForbidden();
    $this->actingAs($assistantA)->patch("{$base}/{$studentA->id}/status", ['status' => 'INACTIVE', 'reason' => 'Motivo valido'])->assertForbidden();
    $this->actingAs($assistantA)->patch("{$base}/{$studentB->id}/status", ['status' => 'INACTIVE', 'reason' => 'Motivo valido'])->assertForbidden();
    $this->actingAs($assistantA)->post("{$base}/{$studentA->id}/enrollments", [
        'classroom_id' => $fixtureA['classroomId'],
        'school_year_id' => $fixtureA['schoolYearId'],
    ])->assertForbidden();
    $this->actingAs($assistantA)->post("{$base}/{$studentB->id}/enrollments", [
        'classroom_id' => $fixtureB['classroomId'],
        'school_year_id' => $fixtureB['schoolYearId'],
    ])->assertForbidden();

    // 3. Granular permissions: students.create only, students.update only, and students.change_status only
    $createOnly = User::factory()->create();
    grantMembership($createOnly, $fixtureA['school'], 'assistant');
    DB::table('institution_user')
        ->where('user_id', $createOnly->id)
        ->where('institution_id', $fixtureA['school']->id)
        ->update(['permissions' => json_encode(['students.create'])]);

    $this->actingAs($createOnly)->post($base, ['first_name' => 'Creado', 'last_name' => 'Granular'])->assertSessionHasNoErrors();
    $this->actingAs($createOnly)->put("{$base}/{$studentA->id}", ['first_name' => 'Bloqueado', 'last_name' => 'Update'])->assertForbidden();
    $this->actingAs($createOnly)->patch("{$base}/{$studentA->id}/status", ['status' => 'INACTIVE', 'reason' => 'Motivo valido'])->assertForbidden();
    $this->actingAs($createOnly)->post("{$base}/{$studentA->id}/enrollments", [
        'classroom_id' => $fixtureA['classroomId'],
        'school_year_id' => $fixtureA['schoolYearId'],
    ])->assertForbidden();

    $updateOnly = User::factory()->create();
    grantMembership($updateOnly, $fixtureA['school'], 'assistant');
    DB::table('institution_user')
        ->where('user_id', $updateOnly->id)
        ->where('institution_id', $fixtureA['school']->id)
        ->update(['permissions' => json_encode(['students.update'])]);

    $this->actingAs($updateOnly)->post($base, ['first_name' => 'Bloqueado', 'last_name' => 'Create'])->assertForbidden();
    $this->actingAs($updateOnly)->put("{$base}/{$studentA->id}", ['first_name' => 'Elena Editada', 'last_name' => 'Mendoza'])->assertSessionHasNoErrors();
    $this->actingAs($updateOnly)->post("{$base}/{$studentA->id}/enrollments", [
        'classroom_id' => $fixtureA['classroomId'],
        'school_year_id' => $fixtureA['schoolYearId'],
    ])->assertSessionHasNoErrors();
    $this->actingAs($updateOnly)->patch("{$base}/{$studentA->id}/status", ['status' => 'INACTIVE', 'reason' => 'Motivo valido'])->assertForbidden();

    $statusOnly = User::factory()->create();
    grantMembership($statusOnly, $fixtureA['school'], 'assistant');
    DB::table('institution_user')
        ->where('user_id', $statusOnly->id)
        ->where('institution_id', $fixtureA['school']->id)
        ->update(['permissions' => json_encode(['students.change_status'])]);

    $this->actingAs($statusOnly)->post($base, ['first_name' => 'Bloqueado', 'last_name' => 'Create'])->assertForbidden();
    $this->actingAs($statusOnly)->put("{$base}/{$studentA->id}", ['first_name' => 'Bloqueado', 'last_name' => 'Update'])->assertForbidden();
    $this->actingAs($statusOnly)->post("{$base}/{$studentA->id}/enrollments", [
        'classroom_id' => $fixtureA['classroomId'],
        'school_year_id' => $fixtureA['schoolYearId'],
    ])->assertForbidden();
    $this->actingAs($statusOnly)->patch("{$base}/{$studentA->id}/status", ['status' => 'INACTIVE', 'reason' => 'Motivo valido'])->assertSessionHasNoErrors();
})->with(['/institutional/students', '/students']);
