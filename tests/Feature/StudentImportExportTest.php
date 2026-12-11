<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentImportBatch;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
        'permissions' => ['*'],
    ]);

    $this->institution = Institution::create([
        'name' => 'COLEGIO BASE IMPORT',
        'address' => 'AV. PRINCIPAL 100',
        'country' => 'PERU',
        'is_active' => true,
    ]);
    grantMembership($this->admin, $this->institution);

    $this->level = EducationalLevel::firstOrCreate(
        ['institution_id' => $this->institution->id, 'code' => 'PRI'],
        ['name' => 'Primaria']
    );
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();

    $this->year = SchoolYear::firstOrCreate(['institution_id' => $this->institution->id, 'name' => '2026'], [
        'starts_at' => '2026-03-01',
        'ends_at' => '2026-12-20',
        'is_active' => true,
    ]);
    $this->year->forceFill(['institution_id' => $this->institution->id])->save();

    $this->classroom = Classroom::firstOrCreate(
        ['institution_id' => $this->institution->id, 'educational_level_id' => $this->level->id, 'grade' => '1.º grado', 'section' => 'A'],
        ['is_active' => true]
    );
    $this->classroom->forceFill(['institution_id' => $this->institution->id])->save();
});

test('can download the excel import template', function () {
    $this->actingAs($this->admin);

    $response = $this->get(route('students.import.template'));
    $response->assertOk();
    $response->assertHeader('content-disposition');
});

test('can export student list to excel', function () {
    $this->actingAs($this->admin);

    $student = Student::create([
        'code' => 'ALU-EXP-01',
        'first_name' => 'Alumno',
        'last_name' => 'Exportable',
    ]);

    $school = Institution::create(['name' => 'COLEGIO', 'address' => 'DIR', 'country' => 'PERU', 'is_active' => true]);
    grantMembership($this->admin, $school);
    $student->forceFill(['institution_id' => $school->id])->save();
    $response = $this->get(route('students.export'));
    $response->assertOk();
    $response->assertHeader('content-disposition');
});

test('can preview and confirm excel import with validation and batch logging', function () {
    Storage::fake('local');
    $this->actingAs($this->admin);

    // Create a real spreadsheet file using PhpSpreadsheet
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();

    // Headers
    $sheet->fromArray([
        ['codigo', 'nombres', 'apellidos', 'tipo_documento', 'numero_documento', 'fecha_nacimiento', 'sexo', 'direccion', 'telefono', 'email', 'nivel', 'grado', 'seccion', 'anio_escolar'],
        ['ALU-IMP-001', 'Rodrigo', 'Paz Soldán', 'DNI', '88776655', '2016-05-12', 'MALE', 'Calle 1', '999111222', 'rodrigo@example.com', 'Primaria', '1.º grado', 'A', '2026'],
        ['', 'Valeria', 'Ríos Ramos', 'DNI', '88776656', '2016-09-20', 'FEMALE', 'Calle 2', '999333444', 'valeria@example.com', 'Primaria', '1.º grado', 'A', '2026'],
        ['ALU-ERR-001', '', 'Sin Nombre', 'DNI', '99887711', '', '', '', '', '', '', '', '', ''], // Invalid row (missing first name)
    ]);

    $tempFile = tempnam(sys_get_temp_dir(), 'test_import_').'.xlsx';
    $writer = new Xlsx($spreadsheet);
    $writer->save($tempFile);

    $uploadedFile = new UploadedFile($tempFile, 'test_students.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

    // 1. Preview
    $previewResponse = $this->post(route('students.import.preview'), [
        'file' => $uploadedFile,
    ]);

    $previewResponse->assertOk();
    $previewData = $previewResponse->json();

    expect($previewData['total_rows'])->toBe(3)
        ->and($previewData['valid_rows_count'])->toBe(2)
        ->and($previewData['error_rows_count'])->toBe(1);

    // 2. Confirm import
    $confirmResponse = $this->postJson(route('students.import.confirm'), [
        'temp_path' => $previewData['temp_path'],
        'original_filename' => 'test_students.xlsx',
    ]);

    $confirmResponse->assertOk();

    // Verify imported students
    $student1 = Student::where('code', 'ALU-IMP-001')->first();
    expect($student1)->not->toBeNull()
        ->and($student1->first_name)->toBe('RODRIGO')
        ->and($student1->last_name)->toBe('PAZ SOLDÁN');

    $student2 = Student::where('document_number', '88776656')->first();
    expect($student2)->not->toBeNull()
        ->and($student2->first_name)->toBe('VALERIA')
        ->and($student2->code)->toStartWith('ALU-'); // Auto-generated code

    // Verify batch log
    $batch = StudentImportBatch::latest()->first();
    expect($batch)->not->toBeNull()
        ->and($batch->total_rows)->toBe(3)
        ->and($batch->imported_rows)->toBe(2)
        ->and($batch->rejected_rows)->toBe(1)
        ->and($batch->status)->toBe('COMPLETED');

    // 3. Download errors excel (both legacy and primary institutional routes)
    $errorsResponse = $this->get(route('students.import.errors', $batch));
    $errorsResponse->assertOk();
    $errorsResponse->assertHeader('content-disposition');

    $this->get(route('institutional.students.import'))->assertOk();
    $this->get(route('students.import.index'))->assertRedirect(route('institutional.students.import'));
    $this->get(route('institutional.students.import.template'))->assertOk();
    $school = Institution::create(['name' => 'COLEGIO', 'address' => 'DIR', 'country' => 'PERU', 'is_active' => true]);
    grantMembership($this->admin, $school);
    $this->get(route('institutional.students.export'))->assertOk();
    $this->get(route('institutional.students.import.errors', $batch))->assertOk();

    @unlink($tempFile);
});

function buildStudentImportUpload(array $rows, string $filename = 'import_test.xlsx'): array
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray($rows);

    $tempFile = tempnam(sys_get_temp_dir(), 'stu_imp_tenant_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tempFile);

    $uploadedFile = new UploadedFile(
        $tempFile,
        $filename,
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true
    );

    return [$uploadedFile, $tempFile];
}

test('isolates student spreadsheet import, temp files, duplicates, foreign references, and batches across institutions on both route groups', function (string $base) {
    Storage::fake('local');

    $schoolA = Institution::create(['name' => 'COLEGIO IMP A', 'address' => 'DIR A', 'country' => 'PERU', 'is_active' => true]);
    $schoolB = Institution::create(['name' => 'COLEGIO IMP B', 'address' => 'DIR B', 'country' => 'PERU', 'is_active' => true]);

    $directorA = User::factory()->create();
    $directorB = User::factory()->create();
    grantMembership($directorA, $schoolA, 'director');
    grantMembership($directorB, $schoolB, 'director');

    $levelA = EducationalLevel::create(['name' => 'Primaria', 'code' => 'PRI-A', 'is_active' => true]);
    $levelA->forceFill(['institution_id' => $schoolA->id])->save();
    $yearA = SchoolYear::create(['name' => '2026-A', 'starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_current' => true, 'is_active' => true]);
    $yearA->forceFill(['institution_id' => $schoolA->id])->save();
    $roomA = Classroom::create(['educational_level_id' => $levelA->id, 'grade' => '2.º grado', 'section' => 'A', 'capacity' => 20, 'is_active' => true]);
    $roomA->forceFill(['institution_id' => $schoolA->id])->save();

    $levelB = EducationalLevel::create(['name' => 'Secundaria Exclusiva B', 'code' => 'SEC-B', 'is_active' => true]);
    $levelB->forceFill(['institution_id' => $schoolB->id])->save();
    $levelBPrimaria = EducationalLevel::create(['name' => 'Primaria', 'code' => 'PRI-B', 'is_active' => true]);
    $levelBPrimaria->forceFill(['institution_id' => $schoolB->id])->save();
    $yearB = SchoolYear::create(['name' => '2026-B', 'starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_current' => true, 'is_active' => true]);
    $yearB->forceFill(['institution_id' => $schoolB->id])->save();
    $roomB = Classroom::create(['educational_level_id' => $levelBPrimaria->id, 'grade' => '2.º grado', 'section' => 'A', 'capacity' => 20, 'is_active' => true]);
    $roomB->forceFill(['institution_id' => $schoolB->id])->save();
    $roomBExclusive = Classroom::create(['educational_level_id' => $levelB->id, 'grade' => '5.º grado', 'section' => 'Z', 'capacity' => 20, 'is_active' => true]);
    $roomBExclusive->forceFill(['institution_id' => $schoolB->id])->save();

    // 1. Template download works on both route families and preserves official headings
    $this->flushSession();
    $templateResponse = $this->actingAs($directorA)->get("{$base}/template")->assertOk();
    $templateResponse->assertHeader('content-disposition');
    $templateBook = IOFactory::load($templateResponse->baseResponse->getFile()->getPathname());
    expect($templateBook->getActiveSheet()->getCell('A1')->getValue())->toBe('codigo')
        ->and($templateBook->getActiveSheet()->getCell('B1')->getValue())->toBe('nombres');
    $templateBook->disconnectWorksheets();

    // 2. School A previews Excel containing 2 valid rows + 2 rows referencing School B's level/classroom and school year
    [$uploadA, $tmpA] = buildStudentImportUpload([
        ['codigo', 'nombres', 'apellidos', 'tipo_documento', 'numero_documento', 'nivel', 'grado', 'seccion', 'anio_escolar'],
        ['ALU-COMUN-01', 'Camila', 'Torres', 'DNI', '71234567', 'Primaria', '2.º grado', 'A', '2026-A'],
        ['', 'Mateo', 'Salas', 'DNI', '71234568', 'Primaria', '2.º grado', 'A', '2026-A'],
        ['ALU-AJENO-AULA', 'Pedro', 'Aula Ajena', 'DNI', '71234569', 'Secundaria Exclusiva B', '5.º grado', 'Z', '2026-A'],
        ['ALU-AJENO-ANIO', 'Lucia', 'Anio Ajeno', 'DNI', '71234570', 'Primaria', '2.º grado', 'A', '2026-B'],
    ], 'colegio_a.xlsx');

    $previewA = $this->actingAs($directorA)
        ->post("{$base}/preview", ['file' => $uploadA])
        ->assertOk()
        ->json();

    expect($previewA['temp_path'])->toStartWith("institutions/{$schoolA->id}/imports/")
        ->and($previewA['total_rows'])->toBe(4)
        ->and($previewA['valid_rows_count'])->toBe(2)
        ->and($previewA['error_rows_count'])->toBe(2);
    Storage::disk('local')->assertExists($previewA['temp_path']);

    // 3. School B cannot hijack or confirm School A's temporary file (404), leaving School A's temp file intact
    $this->flushSession();
    $this->actingAs($directorB)
        ->postJson("{$base}/confirm", [
            'temp_path' => $previewA['temp_path'],
            'original_filename' => 'colegio_a.xlsx',
        ])
        ->assertNotFound();
    Storage::disk('local')->assertExists($previewA['temp_path']);

    // 4. School A confirms its import: Student, StudentEnrollment, and StudentImportBatch save institution_id
    $this->flushSession();
    $confirmA = $this->actingAs($directorA)
        ->postJson("{$base}/confirm", [
            'temp_path' => $previewA['temp_path'],
            'original_filename' => 'colegio_a.xlsx',
        ])
        ->assertOk()
        ->json();

    Storage::disk('local')->assertMissing($previewA['temp_path']);

    $batchA = StudentImportBatch::findOrFail($confirmA['batch']['id']);
    $studentA1 = Student::where('institution_id', $schoolA->id)->where('code', 'ALU-COMUN-01')->firstOrFail();
    $studentA2 = Student::where('institution_id', $schoolA->id)->where('document_number', '71234568')->firstOrFail();
    $expectedFirstSeq = sprintf('ALU-%s-00001', date('Y'));

    expect((int) $batchA->institution_id)->toBe($schoolA->id)
        ->and($batchA->imported_rows)->toBe(2)
        ->and($batchA->rejected_rows)->toBe(2)
        ->and((int) $studentA1->institution_id)->toBe($schoolA->id)
        ->and((int) $studentA2->institution_id)->toBe($schoolA->id)
        ->and($studentA2->code)->toBe($expectedFirstSeq)
        ->and((int) $studentA1->currentEnrollment?->institution_id)->toBe($schoolA->id)
        ->and((int) $studentA1->currentEnrollment?->classroom_id)->toBe($roomA->id)
        ->and((int) $studentA1->currentEnrollment?->school_year_id)->toBe($yearA->id)
        ->and(StudentEnrollment::where('student_id', $studentA1->id)->where('institution_id', $schoolA->id)->exists())->toBeTrue();

    // Error report works for School A and contains the 2 rejected foreign-reference rows
    $errorsDownloadA = $this->actingAs($directorA)->get("{$base}/{$batchA->id}/errors")->assertOk();
    $errorsBook = IOFactory::load($errorsDownloadA->baseResponse->getFile()->getPathname());
    expect($errorsBook->getActiveSheet()->getHighestDataRow())->toBe(3);
    $errorsBook->disconnectWorksheets();

    // 5. Duplicate code and DNI are rejected within School A
    [$dupUploadA, $tmpDupA] = buildStudentImportUpload([
        ['codigo', 'nombres', 'apellidos', 'tipo_documento', 'numero_documento'],
        ['ALU-COMUN-01', 'Repetido', 'Codigo', 'DNI', '79990001'],
        ['ALU-NUEVO-99', 'Repetido', 'Documento', 'DNI', '71234567'],
    ], 'duplicados_a.xlsx');

    $dupPreviewA = $this->actingAs($directorA)
        ->post("{$base}/preview", ['file' => $dupUploadA])
        ->assertOk()
        ->json();

    expect($dupPreviewA['valid_rows_count'])->toBe(0)
        ->and($dupPreviewA['error_rows_count'])->toBe(2);

    // 6. School B gets 404 on School A's batch errors, only sees its own batches, allows same code & DNI as School A, and generates independent 00001 sequence
    $this->flushSession();
    $this->actingAs($directorB)->get("{$base}/{$batchA->id}/errors")->assertNotFound();

    $this->followingRedirects()
        ->get($base)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('students/Import')->has('batches', 0));

    [$uploadB, $tmpB] = buildStudentImportUpload([
        ['codigo', 'nombres', 'apellidos', 'tipo_documento', 'numero_documento', 'nivel', 'grado', 'seccion', 'anio_escolar'],
        ['ALU-COMUN-01', 'Camila B', 'Torres B', 'DNI', '71234567', 'Primaria', '2.º grado', 'A', '2026-B'],
        ['', 'Mateo B', 'Salas B', 'DNI', '71234568', 'Primaria', '2.º grado', 'A', '2026-B'],
    ], 'colegio_b.xlsx');

    $previewB = $this->actingAs($directorB)
        ->post("{$base}/preview", ['file' => $uploadB])
        ->assertOk()
        ->json();

    expect($previewB['temp_path'])->toStartWith("institutions/{$schoolB->id}/imports/")
        ->and($previewB['valid_rows_count'])->toBe(2)
        ->and($previewB['error_rows_count'])->toBe(0);

    $confirmB = $this->actingAs($directorB)
        ->postJson("{$base}/confirm", [
            'temp_path' => $previewB['temp_path'],
            'original_filename' => 'colegio_b.xlsx',
        ])
        ->assertOk()
        ->json();

    $batchB = StudentImportBatch::findOrFail($confirmB['batch']['id']);
    $studentB1 = Student::where('institution_id', $schoolB->id)->where('code', 'ALU-COMUN-01')->firstOrFail();
    $studentB2 = Student::where('institution_id', $schoolB->id)->where('document_number', '71234568')->firstOrFail();

    expect((int) $batchB->institution_id)->toBe($schoolB->id)
        ->and((int) $studentB1->institution_id)->toBe($schoolB->id)
        ->and($studentB1->id)->not->toBe($studentA1->id)
        ->and($studentB2->code)->toBe($expectedFirstSeq)
        ->and((int) $studentB1->currentEnrollment?->institution_id)->toBe($schoolB->id)
        ->and((int) $studentB1->currentEnrollment?->classroom_id)->toBe($roomB->id)
        ->and((int) $studentB1->currentEnrollment?->school_year_id)->toBe($yearB->id);

    $this->followingRedirects()
        ->get($base)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('students/Import')
            ->has('batches', 1)
            ->where('batches.0.id', $batchB->id)
        );

    @unlink($tmpA);
    @unlink($tmpDupA);
    @unlink($tmpB);
})->with(['/institutional/students/import', '/students/import']);

test('enforces 403 for users without membership or without students.import permission across both import route groups', function (string $base) {
    Storage::fake('local');

    $school = Institution::create(['name' => 'COLEGIO PERM IMP', 'address' => 'DIR', 'country' => 'PERU', 'is_active' => true]);
    $batch = new StudentImportBatch([
        'original_filename' => 'lote.xlsx',
        'total_rows' => 1,
        'imported_rows' => 0,
        'rejected_rows' => 1,
        'status' => 'COMPLETED',
        'errors_data' => [],
    ]);
    $batch->forceFill(['institution_id' => $school->id])->save();

    [$upload, $tmp] = buildStudentImportUpload([
        ['codigo', 'nombres', 'apellidos'],
        ['ALU-01', 'Ana', 'Perez'],
    ]);

    // 1. Legacy admin without institution_user membership receives 403 on all operations
    $nonMemberAdmin = User::factory()->create(['role' => 'admin', 'permissions' => ['*']]);
    $this->flushSession();
    $this->actingAs($nonMemberAdmin)->get($base)->assertForbidden();
    $this->actingAs($nonMemberAdmin)->get("{$base}/template")->assertForbidden();
    $this->actingAs($nonMemberAdmin)->post("{$base}/preview", ['file' => $upload])->assertForbidden();
    $this->actingAs($nonMemberAdmin)->postJson("{$base}/confirm", ['temp_path' => "institutions/{$school->id}/imports/import_00000000-0000-0000-0000-000000000000.xlsx", 'original_filename' => 'x.xlsx'])->assertForbidden();
    $this->actingAs($nonMemberAdmin)->get("{$base}/{$batch->id}/errors")->assertForbidden();

    // 2. Active member without students.import (assistant / students.create only) receives 403 on all operations
    $withoutImportPerm = User::factory()->create();
    grantMembership($withoutImportPerm, $school, 'assistant');
    DB::table('institution_user')
        ->where('user_id', $withoutImportPerm->id)
        ->where('institution_id', $school->id)
        ->update(['permissions' => json_encode(['students.create', 'students.update'])]);

    $this->flushSession();
    $this->actingAs($withoutImportPerm)->get($base)->assertForbidden();
    $this->actingAs($withoutImportPerm)->get("{$base}/template")->assertForbidden();
    $this->actingAs($withoutImportPerm)->post("{$base}/preview", ['file' => $upload])->assertForbidden();
    $this->actingAs($withoutImportPerm)->postJson("{$base}/confirm", ['temp_path' => "institutions/{$school->id}/imports/import_00000000-0000-0000-0000-000000000000.xlsx", 'original_filename' => 'x.xlsx'])->assertForbidden();
    $this->actingAs($withoutImportPerm)->get("{$base}/{$batch->id}/errors")->assertForbidden();

    @unlink($tmp);
})->with(['/institutional/students/import', '/students/import']);
