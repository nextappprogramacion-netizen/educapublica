<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\Students\Actions\AssignStudentClassroom;
use App\Modules\Students\Actions\CreateStudent;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentStatusLog;
use App\Modules\Students\Services\StudentService;
use App\Support\Tenancy\MissingTenantContextException;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

test('student model isolates currentEnrollment, latestAttendanceEvent, and related collections across institutions in direct queries and eager loading without N+1', function () {
    $schoolA = Institution::create(['name' => 'RELACIONES A', 'address' => 'AV. A', 'country' => 'PERU', 'is_active' => true]);
    $schoolB = Institution::create(['name' => 'RELACIONES B', 'address' => 'AV. B', 'country' => 'PERU', 'is_active' => true]);
    $operator = User::factory()->create();

    $levelA = DB::table('educational_levels')->insertGetId([
        'institution_id' => $schoolA->id,
        'name' => 'PRIMARIA A',
        'code' => 'PRI-REL-A',
        'is_active' => true,
    ]);
    $levelB = DB::table('educational_levels')->insertGetId([
        'institution_id' => $schoolB->id,
        'name' => 'PRIMARIA B',
        'code' => 'PRI-REL-B',
        'is_active' => true,
    ]);

    $roomA2025 = DB::table('classrooms')->insertGetId([
        'institution_id' => $schoolA->id,
        'educational_level_id' => $levelA,
        'grade' => '1RO',
        'section' => 'A',
        'is_active' => true,
    ]);
    $roomA2026 = DB::table('classrooms')->insertGetId([
        'institution_id' => $schoolA->id,
        'educational_level_id' => $levelA,
        'grade' => '2DO',
        'section' => 'A',
        'is_active' => true,
    ]);
    $roomB2025 = DB::table('classrooms')->insertGetId([
        'institution_id' => $schoolB->id,
        'educational_level_id' => $levelB,
        'grade' => '1RO',
        'section' => 'B',
        'is_active' => true,
    ]);
    $roomB2026 = DB::table('classrooms')->insertGetId([
        'institution_id' => $schoolB->id,
        'educational_level_id' => $levelB,
        'grade' => '2DO',
        'section' => 'B',
        'is_active' => true,
    ]);

    // Each institution has its own inactive previous year (2025) and its own active current year (2026)
    $yearA2025 = DB::table('school_years')->insertGetId([
        'institution_id' => $schoolA->id,
        'name' => '2025',
        'starts_at' => '2025-03-01',
        'ends_at' => '2025-12-20',
        'status' => 'CLOSED',
        'is_current' => false,
        'is_active' => false,
    ]);
    $yearA2026 = DB::table('school_years')->insertGetId([
        'institution_id' => $schoolA->id,
        'name' => '2026',
        'starts_at' => '2026-03-01',
        'ends_at' => '2026-12-20',
        'status' => 'ACTIVE',
        'is_current' => true,
        'is_active' => true,
    ]);
    $yearB2025 = DB::table('school_years')->insertGetId([
        'institution_id' => $schoolB->id,
        'name' => '2025',
        'starts_at' => '2025-03-01',
        'ends_at' => '2025-12-20',
        'status' => 'CLOSED',
        'is_current' => false,
        'is_active' => false,
    ]);
    $yearB2026 = DB::table('school_years')->insertGetId([
        'institution_id' => $schoolB->id,
        'name' => '2026',
        'starts_at' => '2026-03-01',
        'ends_at' => '2026-12-20',
        'status' => 'ACTIVE',
        'is_current' => true,
        'is_active' => true,
    ]);

    $studentA = new Student(['code' => 'REL-A-01', 'first_name' => 'Sofia', 'last_name' => 'Alvarez', 'status' => StudentStatus::Active]);
    $studentA->forceFill(['institution_id' => $schoolA->id])->save();

    $studentAPastOnly = new Student(['code' => 'REL-A-02', 'first_name' => 'Bruno', 'last_name' => 'Antiguo', 'status' => StudentStatus::Active]);
    $studentAPastOnly->forceFill(['institution_id' => $schoolA->id])->save();

    $studentB = new Student(['code' => 'REL-B-01', 'first_name' => 'Camila', 'last_name' => 'Benitez', 'status' => StudentStatus::Active]);
    $studentB->forceFill(['institution_id' => $schoolB->id])->save();

    $studentBExtra = new Student(['code' => 'REL-B-02', 'first_name' => 'Daniel', 'last_name' => 'Bravo', 'status' => StudentStatus::Active]);
    $studentBExtra->forceFill(['institution_id' => $schoolB->id])->save();

    // Enrollments: previous years (even with ACTIVE row status), current active years, and cross-institution anomaly
    $enrollmentA2025 = DB::table('student_enrollments')->insertGetId([
        'institution_id' => $schoolA->id,
        'student_id' => $studentA->id,
        'classroom_id' => $roomA2025,
        'school_year_id' => $yearA2025,
        'status' => 'ACTIVE',
        'enrolled_at' => '2025-03-02',
    ]);
    $enrollmentA2026 = DB::table('student_enrollments')->insertGetId([
        'institution_id' => $schoolA->id,
        'student_id' => $studentA->id,
        'classroom_id' => $roomA2026,
        'school_year_id' => $yearA2026,
        'status' => 'ACTIVE',
        'enrolled_at' => '2026-03-02',
    ]);
    // Foreign enrollment pointing to B's active year with higher ID must never override A's enrollment
    DB::table('student_enrollments')->insert([
        'institution_id' => $schoolB->id,
        'student_id' => $studentA->id,
        'classroom_id' => $roomB2026,
        'school_year_id' => $yearB2026,
        'status' => 'ACTIVE',
        'enrolled_at' => '2026-04-01',
    ]);

    // Student with only a previous-year enrollment must not receive it as currentEnrollment
    DB::table('student_enrollments')->insert([
        'institution_id' => $schoolA->id,
        'student_id' => $studentAPastOnly->id,
        'classroom_id' => $roomA2025,
        'school_year_id' => $yearA2025,
        'status' => 'ACTIVE',
        'enrolled_at' => '2025-03-05',
    ]);

    $enrollmentB2025 = DB::table('student_enrollments')->insertGetId([
        'institution_id' => $schoolB->id,
        'student_id' => $studentB->id,
        'classroom_id' => $roomB2025,
        'school_year_id' => $yearB2025,
        'status' => 'ACTIVE',
        'enrolled_at' => '2025-03-02',
    ]);
    $enrollmentB2026 = DB::table('student_enrollments')->insertGetId([
        'institution_id' => $schoolB->id,
        'student_id' => $studentB->id,
        'classroom_id' => $roomB2026,
        'school_year_id' => $yearB2026,
        'status' => 'ACTIVE',
        'enrolled_at' => '2026-03-03',
    ]);

    // Status logs & QR codes (own vs foreign institution)
    $logA = DB::table('student_status_logs')->insertGetId([
        'institution_id' => $schoolA->id,
        'student_id' => $studentA->id,
        'previous_status' => 'ACTIVE',
        'new_status' => 'INACTIVE',
        'reason' => 'PROPIO A',
        'changed_by' => $operator->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('student_status_logs')->insert([
        'institution_id' => $schoolB->id,
        'student_id' => $studentA->id,
        'previous_status' => 'INACTIVE',
        'new_status' => 'ACTIVE',
        'reason' => 'AJENO B',
        'changed_by' => $operator->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $qrARevoked = DB::table('student_qr_codes')->insertGetId([
        'institution_id' => $schoolA->id,
        'student_id' => $studentA->id,
        'token_hash' => hash('sha256', 'qr-a-revoked'),
        'status' => 'REVOKED',
        'issued_at' => '2026-03-01 08:00:00',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $qrAForeignActive = DB::table('student_qr_codes')->insertGetId([
        'institution_id' => $schoolB->id,
        'student_id' => $studentA->id,
        'token_hash' => hash('sha256', 'qr-a-foreign-b'),
        'status' => 'ACTIVE',
        'issued_at' => '2026-03-02 08:00:00',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $qrBActive = DB::table('student_qr_codes')->insertGetId([
        'institution_id' => $schoolB->id,
        'student_id' => $studentB->id,
        'token_hash' => hash('sha256', 'qr-b-active'),
        'status' => 'ACTIVE',
        'issued_at' => '2026-03-02 08:00:00',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Gates and Attendance Events (own valid, own voided, foreign institution with newer timestamp, and null institution)
    $gateA = DB::table('attendance_gates')->insertGetId([
        'institution_id' => $schoolA->id,
        'name' => 'PUERTA A',
        'code' => 'GATE-REL-A',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $gateB = DB::table('attendance_gates')->insertGetId([
        'institution_id' => $schoolB->id,
        'name' => 'PUERTA B',
        'code' => 'GATE-REL-B',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $eventAEarly = DB::table('attendance_events')->insertGetId([
        'institution_id' => $schoolA->id,
        'student_id' => $studentA->id,
        'student_qr_code_id' => $qrARevoked,
        'attendance_gate_id' => $gateA,
        'operator_id' => $operator->id,
        'event_type' => 'ENTRY',
        'occurred_at' => '2026-05-10 07:25:00',
        'idempotency_key' => (string) Str::uuid(),
        'source' => 'SCANNER',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $eventALatestValid = DB::table('attendance_events')->insertGetId([
        'institution_id' => $schoolA->id,
        'student_id' => $studentA->id,
        'student_qr_code_id' => $qrARevoked,
        'attendance_gate_id' => $gateA,
        'operator_id' => $operator->id,
        'event_type' => 'EXIT',
        'occurred_at' => '2026-05-10 13:30:00',
        'idempotency_key' => (string) Str::uuid(),
        'source' => 'SCANNER',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $eventAVoided = DB::table('attendance_events')->insertGetId([
        'institution_id' => $schoolA->id,
        'student_id' => $studentA->id,
        'student_qr_code_id' => $qrARevoked,
        'attendance_gate_id' => $gateA,
        'operator_id' => $operator->id,
        'event_type' => 'ENTRY',
        'occurred_at' => '2026-05-10 14:00:00',
        'idempotency_key' => (string) Str::uuid(),
        'source' => 'SCANNER',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('attendance_event_adjustments')->insert([
        'institution_id' => $schoolA->id,
        'attendance_event_id' => $eventAVoided,
        'adjustment_type' => 'VOID',
        'reason' => 'LECTURA ERRONEA',
        'created_by' => $operator->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Foreign event (School B) and unowned NULL event on studentA with newer occurred_at timestamps
    DB::table('attendance_events')->insert([
        'institution_id' => $schoolB->id,
        'student_id' => $studentA->id,
        'student_qr_code_id' => $qrAForeignActive,
        'attendance_gate_id' => $gateB,
        'operator_id' => $operator->id,
        'event_type' => 'ENTRY',
        'occurred_at' => '2026-05-10 16:00:00',
        'idempotency_key' => (string) Str::uuid(),
        'source' => 'SCANNER',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('attendance_events')->insert([
        'institution_id' => null,
        'student_id' => $studentA->id,
        'student_qr_code_id' => $qrARevoked,
        'attendance_gate_id' => $gateA,
        'operator_id' => $operator->id,
        'event_type' => 'ENTRY',
        'occurred_at' => '2026-05-10 17:00:00',
        'idempotency_key' => (string) Str::uuid(),
        'source' => 'SCANNER',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $eventBLatestValid = DB::table('attendance_events')->insertGetId([
        'institution_id' => $schoolB->id,
        'student_id' => $studentB->id,
        'student_qr_code_id' => $qrBActive,
        'attendance_gate_id' => $gateB,
        'operator_id' => $operator->id,
        'event_type' => 'ENTRY',
        'occurred_at' => '2026-05-10 07:45:00',
        'idempotency_key' => (string) Str::uuid(),
        'source' => 'SCANNER',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    // Foreign event (School A) on studentB with newer timestamp
    DB::table('attendance_events')->insert([
        'institution_id' => $schoolA->id,
        'student_id' => $studentB->id,
        'student_qr_code_id' => $qrBActive,
        'attendance_gate_id' => $gateA,
        'operator_id' => $operator->id,
        'event_type' => 'EXIT',
        'occurred_at' => '2026-05-10 18:00:00',
        'idempotency_key' => (string) Str::uuid(),
        'source' => 'SCANNER',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // 1. Direct relationship queries on fresh model instances
    $directA = $studentA->fresh();
    $directAPast = $studentAPastOnly->fresh();
    $directB = $studentB->fresh();

    expect($directA->currentEnrollment?->id)->toBe($enrollmentA2026)
        ->and($directAPast->currentEnrollment)->toBeNull()
        ->and($directB->currentEnrollment?->id)->toBe($enrollmentB2026)
        ->and($directA->enrollments->pluck('id')->all())->toBe([$enrollmentA2026, $enrollmentA2025])
        ->and($directB->enrollments->pluck('id')->all())->toBe([$enrollmentB2026, $enrollmentB2025])
        ->and($directA->latestAttendanceEvent?->id)->toBe($eventALatestValid)
        ->and($directAPast->latestAttendanceEvent)->toBeNull()
        ->and($directB->latestAttendanceEvent?->id)->toBe($eventBLatestValid)
        ->and($directA->attendanceEvents->pluck('id')->all())->toBe([$eventAVoided, $eventALatestValid, $eventAEarly])
        ->and($directB->attendanceEvents->pluck('id')->all())->toBe([$eventBLatestValid])
        ->and($directA->statusLogs->pluck('id')->all())->toBe([$logA])
        ->and($directA->qrCodes->pluck('id')->all())->toBe([$qrARevoked])
        ->and($directA->activeQrCode)->toBeNull()
        ->and($directA->hasActiveQr())->toBeFalse()
        ->and($directB->activeQrCode?->id)->toBe($qrBActive)
        ->and($directB->hasActiveQr())->toBeTrue();

    // 2. Eager loading across multiple students of both institutions without N+1 queries
    DB::flushQueryLog();
    DB::enableQueryLog();

    $eagerStudents = Student::query()
        ->with([
            'currentEnrollment',
            'latestAttendanceEvent',
            'enrollments',
            'attendanceEvents',
            'statusLogs',
            'qrCodes',
            'activeQrCode',
        ])
        ->whereIn('id', [$studentA->id, $studentAPastOnly->id, $studentB->id, $studentBExtra->id])
        ->get()
        ->keyBy('id');

    $queriesDuringEagerLoad = count(DB::getQueryLog());
    expect($queriesDuringEagerLoad)->toBe(8); // 1 parent query + 7 batched relationship queries (constant, no N+1)

    DB::flushQueryLog();

    $eagerA = $eagerStudents->get($studentA->id);
    $eagerAPast = $eagerStudents->get($studentAPastOnly->id);
    $eagerB = $eagerStudents->get($studentB->id);
    $eagerBExtra = $eagerStudents->get($studentBExtra->id);

    expect($eagerA->currentEnrollment?->id)->toBe($enrollmentA2026)
        ->and($eagerAPast->currentEnrollment)->toBeNull()
        ->and($eagerB->currentEnrollment?->id)->toBe($enrollmentB2026)
        ->and($eagerBExtra->currentEnrollment)->toBeNull()
        ->and($eagerA->enrollments->pluck('id')->all())->toBe([$enrollmentA2026, $enrollmentA2025])
        ->and($eagerB->enrollments->pluck('id')->all())->toBe([$enrollmentB2026, $enrollmentB2025])
        ->and($eagerA->latestAttendanceEvent?->id)->toBe($eventALatestValid)
        ->and($eagerAPast->latestAttendanceEvent)->toBeNull()
        ->and($eagerB->latestAttendanceEvent?->id)->toBe($eventBLatestValid)
        ->and($eagerBExtra->latestAttendanceEvent)->toBeNull()
        ->and($eagerA->attendanceEvents->pluck('id')->all())->toBe([$eventAVoided, $eventALatestValid, $eventAEarly])
        ->and($eagerB->attendanceEvents->pluck('id')->all())->toBe([$eventBLatestValid])
        ->and($eagerA->statusLogs->pluck('id')->all())->toBe([$logA])
        ->and($eagerA->qrCodes->pluck('id')->all())->toBe([$qrARevoked])
        ->and($eagerA->activeQrCode)->toBeNull()
        ->and($eagerB->activeQrCode?->id)->toBe($qrBActive)
        ->and(count(DB::getQueryLog()))->toBe(0);

    DB::disableQueryLog();
});

test('rejects CreateStudent, AssignStudentClassroom, generateNextCode, and storePhoto when TenantContext is missing without queries, writes, or stored files', function () {
    Storage::fake('public');

    $fixture = createIsolatedStudentWriteFixture('CTX');
    $existingStudent = new Student([
        'code' => 'ALU-CTX-01',
        'first_name' => 'Alumno',
        'last_name' => 'Existente',
        'status' => StudentStatus::Active,
    ]);
    $existingStudent->forceFill(['institution_id' => $fixture['school']->id])->save();

    app(TenantContext::class)->clear();

    $initialStudentsCount = Student::withTrashed()->count();
    $initialEnrollmentsCount = StudentEnrollment::count();

    DB::flushQueryLog();
    DB::enableQueryLog();

    expect(fn () => app(StudentService::class)->generateNextCode())
        ->toThrow(MissingTenantContextException::class);

    expect(fn () => app(StudentService::class)->generateNextCode(institutionId: $fixture['school']->id))
        ->toThrow(MissingTenantContextException::class);

    expect(fn () => app(StudentService::class)->storePhoto(UploadedFile::fake()->image('sin-contexto.jpg', 200, 200)))
        ->toThrow(MissingTenantContextException::class);

    expect(fn () => app(CreateStudent::class)->execute([
        'first_name' => 'Intento',
        'last_name' => 'Sin Contexto',
        'classroom_id' => $fixture['classroomId'],
        'school_year_id' => $fixture['schoolYearId'],
    ], UploadedFile::fake()->image('alumno-sin-contexto.png', 200, 200)))
        ->toThrow(MissingTenantContextException::class);

    expect(fn () => app(AssignStudentClassroom::class)->execute(
        $existingStudent,
        $fixture['classroomId'],
        $fixture['schoolYearId'],
    ))->toThrow(MissingTenantContextException::class);

    expect(count(DB::getQueryLog()))->toBe(0)
        ->and(Student::withTrashed()->count())->toBe($initialStudentsCount)
        ->and(StudentEnrollment::count())->toBe($initialEnrollmentsCount)
        ->and(Storage::disk('public')->allFiles())->toBe([]);

    DB::disableQueryLog();
});
